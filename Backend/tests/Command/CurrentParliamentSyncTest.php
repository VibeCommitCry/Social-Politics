<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\Activity;
use App\Entity\AgendaPoint;
use App\Entity\Decision;
use App\Entity\Fraction;
use App\Entity\GovermentCase;
use App\Entity\GovermentCaseDecision;
use App\Tests\Support\TruncatesTables;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * `app:sync:all` against a fake record that, unlike the one in ApiTestCase, applies the
 * `GewijzigdOp` condition and ordering, so that resuming can be observed. No API endpoint shows
 * cases or meetings yet, so these tests look in the database.
 */
final class CurrentParliamentSyncTest extends KernelTestCase
{
    use TruncatesTables;

    private const ENTITIES = [
        'Activiteit' => Activity::class,
        'Agendapunt' => AgendaPoint::class,
        'Besluit' => Decision::class,
        'Zaak' => GovermentCase::class,
    ];

    /** @var array<string, list<array<string, mixed>>> records per OData entity set */
    private array $records = [];

    /** @var array<string, list<string>> the $filter of each request per entity set */
    private array $filters = [];

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->records = [];
        $this->filters = [];

        static::getContainer()->set('goverment_odata_api.client', new MockHttpClient($this->respond(...), 'https://odata.test/OData/v5/'));

        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->truncateAllTables($this->em->getConnection());
    }

    private function respond(string $method, string $url): MockResponse
    {
        $set = basename((string) parse_url($url, PHP_URL_PATH));
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $filter = \is_string($query['$filter'] ?? null) ? $query['$filter'] : '';
        $this->filters[$set][] = $filter;

        $rows = $this->records[$set] ?? [];
        if (preg_match('/(?<![\w\/])GewijzigdOp ge (\S+)/', $filter, $match) === 1) {
            $rows = array_filter($rows, static fn(array $row) => \is_string($row['GewijzigdOp']) && new \DateTimeImmutable($row['GewijzigdOp']) >= new \DateTimeImmutable($match[1]));
        }
        usort($rows, static fn(array $a, array $b) => ($a['GewijzigdOp'] ?? '') <=> ($b['GewijzigdOp'] ?? ''));

        $rows = \array_slice($rows, (int) ($query['$skip'] ?? 0), isset($query['$top']) ? (int) $query['$top'] : null);

        return new MockResponse(json_encode(['value' => $rows], JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return list<array<string, mixed>>
     */
    private static function rows(string $prefix, int $count, array $extra = [], ?string $sameMoment = null): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = $extra + [
                'Id' => sprintf('%s0000000-0000-4000-8000-%012d', $prefix, $i),
                'GewijzigdOp' => $sameMoment ?? sprintf('2026-03-01T10:%02d:%02d+01:00', intdiv($i, 60), $i % 60),
            ];
        }

        return $rows;
    }

    /**
     * @param array<string, int> $input
     */
    private function runSync(string $command, array $input = []): void
    {
        \assert(static::$kernel !== null);
        $application = new Application(static::$kernel);
        $application->setAutoExit(false);

        $tester = new ApplicationTester($application);
        $tester->run(['command' => $command] + $input);

        $tester->assertCommandIsSuccessful($tester->getDisplay());
    }

    /**
     * @param class-string $class
     */
    private function stored(string $class): int
    {
        return $this->em->getRepository($class)->count([]);
    }

    public function testMeetingsAgendaPointsDecisionsAndCasesAreAskedForFromTheStartOfTheParliament(): void
    {
        $this->runSync('app:sync:all');

        $start = '2025-11-11T23:00:00Z';
        self::assertStringContainsString("Datum ge {$start}", $this->filters['Activiteit'][0]);
        self::assertStringContainsString("Activiteit/Datum ge {$start}", $this->filters['Agendapunt'][0]);
        self::assertStringContainsString("Agendapunt/Activiteit/Datum ge {$start}", $this->filters['Besluit'][0]);
        self::assertStringContainsString("Datum ge {$start}", $this->filters['Zaak'][0]);
        self::assertStringNotContainsString($start, $this->filters['Fractie'][0]);
    }

    public function testEarlierPartiesAreStillSynced(): void
    {
        $this->records['Fractie'] = self::rows('f', 1, ['DatumInactief' => '2023-12-05T00:00:00+01:00']);

        $this->runSync('app:sync:all');

        self::assertSame(1, $this->stored(Fraction::class));
    }

    public function testRepeatedRunsReachEveryRecordAndCreateNoDuplicates(): void
    {
        $this->records = [
            'Activiteit' => self::rows('a', 5),
            'Agendapunt' => self::rows('b', 5),
            'Besluit' => self::rows('d', 5, ['Agendapunt_Id' => 'b0000000-0000-4000-8000-000000000001']),
            'Zaak' => self::rows('c', 5),
        ];
        $commands = ['app:sync:activity', 'app:sync:agendapoint', 'app:sync:decision', 'app:sync:case'];

        foreach ($commands as $command) {
            $this->runSync($command, ['--max' => 2, '--top' => 2]);
        }
        foreach (self::ENTITIES as $class) {
            self::assertSame(2, $this->stored($class), $class);
        }

        // Each later run starts on the last record of the run before it.
        for ($run = 0; $run < 4; $run++) {
            foreach ($commands as $command) {
                $this->runSync($command, ['--max' => 2, '--top' => 2]);
            }
        }
        foreach (self::ENTITIES as $class) {
            self::assertSame(5, $this->stored($class), $class);
        }
    }

    public function testMoreChangesInOneSecondThanARunMayHoldDoNotStallTheSync(): void
    {
        $this->records['Zaak'] = [
            ...self::rows('c', 5, sameMoment: '2026-03-01T10:00:00+01:00'),
            ['Id' => 'e0000000-0000-4000-8000-000000000001', 'GewijzigdOp' => '2026-03-02T10:00:00+01:00'],
        ];

        $this->runSync('app:sync:case', ['--max' => 2, '--top' => 2]);
        $this->runSync('app:sync:case', ['--max' => 2, '--top' => 2]);

        self::assertSame(6, $this->stored(GovermentCase::class));
    }

    public function testCaseSyncPaginatesByDefault(): void
    {
        $this->records['Zaak'] = self::rows('c', 5);

        $this->runSync('app:sync:case', ['--top' => 2]);

        self::assertSame(5, $this->stored(GovermentCase::class));
    }

    public function testRunningTwiceCreatesNoDuplicates(): void
    {
        $decision = ['Id' => 'd0000000-0000-4000-8000-000000000001', 'Agendapunt_Id' => 'b0000000-0000-4000-8000-000000000001'];
        $this->records = [
            'Activiteit' => self::rows('a', 2),
            'Agendapunt' => self::rows('b', 2),
            'Besluit' => self::rows('d', 1, $decision),
            'Zaak' => self::rows('c', 1, ['Besluit' => [$decision]]),
        ];

        $this->runSync('app:sync:all');
        $this->runSync('app:sync:all');

        self::assertSame(2, $this->stored(Activity::class));
        self::assertSame(2, $this->stored(AgendaPoint::class));
        self::assertSame(1, $this->stored(Decision::class));
        self::assertSame(1, $this->stored(GovermentCase::class));
        self::assertSame(1, $this->stored(GovermentCaseDecision::class));
    }

    public function testADecisionMadeAfterItsCaseWasSyncedIsLinkedToIt(): void
    {
        $this->records['Zaak'] = self::rows('c', 1);
        $this->runSync('app:sync:all');

        // The case itself is unchanged, so only the decision comes in.
        $this->records['Besluit'] = self::rows('d', 1, [
            'Agendapunt_Id' => 'b0000000-0000-4000-8000-000000000001',
            'Zaak' => [['Id' => 'c0000000-0000-4000-8000-000000000001'], ['Id' => 'c0000000-0000-4000-8000-00000000ffff']],
        ]);
        $this->runSync('app:sync:all');

        self::assertSame(1, $this->stored(GovermentCaseDecision::class));
    }
}
