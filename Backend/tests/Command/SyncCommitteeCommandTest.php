<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\SyncCommitteeCommand;
use App\Dto\ActivityDto;
use App\Entity\Activity;
use App\Entity\Committee;
use App\Service\SyncService;
use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SyncCommitteeCommandTest extends DatabaseTestCase
{
    private const COMMITTEE_ID = 'c8fca908-279a-44e2-9f7a-0199e521c28f';

    /**
     * @return list<array<string, mixed>>
     */
    private static function committees(int $count, int $offset = 0): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['Id' => sprintf('c0000000-0000-4000-8000-%012d', $offset + $i)];
        }

        return $rows;
    }

    /**
     * @param list<list<array<string, mixed>>> $pages
     * @param list<array<string, string>>      $requests
     */
    private function tester(array $pages, array &$requests = []): CommandTester
    {
        $service = new SyncService($this->apiProvider($pages, $requests), $this->importerService());

        return new CommandTester(new SyncCommitteeCommand($service));
    }

    public function testPagesThroughEveryCommitteeWithStableOrdering(): void
    {
        $requests = [];
        $tester = $this->tester([self::committees(2), self::committees(1, 2)], $requests);
        $tester->execute(['--top' => 2]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(3, $this->em->getRepository(Committee::class)->count([]));
        self::assertSame(['0', '2'], array_column($requests, '$skip'));
        self::assertSame('Id asc', $requests[0]['$orderby']);
    }

    public function testInactiveCommitteeIsImportedWithItsFields(): void
    {
        $this->tester([[[
            'Id' => self::COMMITTEE_ID,
            'Nummer' => 4781,
            'Afkorting' => 'LNV',
            'NaamNL' => 'Vaste commissie voor Landbouw, Natuur en Voedselkwaliteit',
            'NaamEN' => 'Agriculture, Nature and Food Quality',
            'Soort' => 'Vaste commissies',
            'DatumActief' => '2017-11-09T00:00:00+01:00',
            'DatumInactief' => '2024-07-02T00:00:00+02:00',
            'GewijzigdOp' => '2026-02-11T13:48:13.5205269+01:00',
            'Verwijderd' => false,
        ]]])->execute([]);

        $committee = $this->em->find(Committee::class, self::COMMITTEE_ID);

        self::assertNotNull($committee);
        self::assertSame(4781, $committee->getNumber());
        self::assertSame('LNV', $committee->getAbbreviation());
        self::assertSame('Vaste commissies', $committee->getType());
        self::assertSame('2017-11-09', $committee->getActiveFrom()?->format('Y-m-d'));
        self::assertSame('2024-07-02', $committee->getActiveUntil()?->format('Y-m-d'));
        self::assertNotNull($committee->getUpdatedAt());
        self::assertFalse($committee->isDeleted());
    }

    public function testSecondRunUpdatesInPlace(): void
    {
        $this->tester([[['Id' => self::COMMITTEE_ID, 'Afkorting' => 'LNV']]])->execute([]);
        $this->tester([[['Id' => self::COMMITTEE_ID, 'Afkorting' => 'LVVN']]])->execute([]);

        self::assertSame(1, $this->em->getRepository(Committee::class)->count([]));
        self::assertSame('LVVN', $this->em->find(Committee::class, self::COMMITTEE_ID)?->getAbbreviation());
    }

    public function testMaxStopsTheRun(): void
    {
        $tester = $this->tester([self::committees(5)]);
        $tester->execute(['--max' => 2, '--top' => 5]);

        self::assertSame(2, $this->em->getRepository(Committee::class)->count([]));
        self::assertStringContainsString('Reached max of 2', $tester->getDisplay());
    }

    public function testActivitySyncedAfterItsCommitteeIsLinked(): void
    {
        $this->tester([[['Id' => self::COMMITTEE_ID]]])->execute([]);
        $this->importActivity();

        self::assertSame(self::COMMITTEE_ID, $this->activity()->getLeadCommittee()?->getId());
    }

    public function testActivitySyncedBeforeItsCommitteeIsLinkedByTheCommitteeSync(): void
    {
        $this->importActivity();
        self::assertNull($this->activity()->getLeadCommittee());
        self::assertSame(self::COMMITTEE_ID, $this->activity()->getLeadCommitteeSourceId());

        $this->tester([[['Id' => self::COMMITTEE_ID]]])->execute([]);
        $this->em->clear();

        self::assertSame(self::COMMITTEE_ID, $this->activity()->getLeadCommittee()?->getId());
    }

    private function importActivity(): void
    {
        $this->importerService()->importerForDto(ActivityDto::class)->import(
            new ActivityDto(id: self::ACTIVITY_ID, leadCommitteeId: self::COMMITTEE_ID),
        );
    }

    private function activity(): Activity
    {
        $activity = $this->em->find(Activity::class, self::ACTIVITY_ID);
        self::assertNotNull($activity);

        return $activity;
    }
}
