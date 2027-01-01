<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\SyncAgendaPointCommand;
use App\Dto\DecisionDto;
use App\Entity\AgendaPoint;
use App\Entity\Decision;
use App\Repository\DecisionRepository;
use App\Tests\Support\DatabaseTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SyncAgendaPointCommandTest extends DatabaseTestCase
{
    private static function agendaPointId(int $n): string
    {
        return sprintf('a0000000-0000-4000-8000-%012d', $n);
    }

    /**
     * @return list<array<string, string>>
     */
    private static function agendaPoints(int $count, int $offset = 0): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'Id' => self::agendaPointId($offset + $i),
                'Activiteit_Id' => self::ACTIVITY_ID,
                'Onderwerp' => 'Agendapunt ' . ($offset + $i),
            ];
        }

        return $rows;
    }

    /**
     * @param list<MockResponse|list<array<string, mixed>>> $responses
     * @param list<array<string, string>> $requests
     */
    private function command(array $responses, array &$requests = []): CommandTester
    {
        return new CommandTester(new SyncAgendaPointCommand(
            $this->resumableSync($this->apiProvider($responses, $requests)),
            $this->importerService(),
        ));
    }

    public function testImportsEveryAgendaPointOfTheCurrentParliament(): void
    {
        $requests = [];
        $tester = $this->command([self::agendaPoints(2), self::agendaPoints(1, 2)], $requests);
        $tester->execute(['--top' => 2]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(3, $this->em->getRepository(AgendaPoint::class)->count([]));
        self::assertStringContainsString('3 total', $tester->getDisplay());
        self::assertCount(2, $requests);
        self::assertStringContainsString("Activiteit/Kamer eq 'Tweede Kamer'", $requests[0]['$filter']);
        self::assertStringContainsString('Activiteit/Datum ge 2025-11-11T23:00:00Z', $requests[0]['$filter']);
    }

    public function testImportedAgendaPointIsLinkedToItsDecision(): void
    {
        $decisions = $this->repository(Decision::class);
        \assert($decisions instanceof DecisionRepository);
        $decisions->saveDtoAsEntity(new DecisionDto(id: self::DECISION_ID, agendaItemId: self::agendaPointId(1)));

        $this->command([self::agendaPoints(1)])->execute([]);

        $decision = $this->em->find(Decision::class, self::DECISION_ID);

        self::assertSame(self::agendaPointId(1), $decision?->getAgendaPoint()?->getId());
    }

    public function testAgendaPointWithoutSyncedActivityIsKeptWithNullActivity(): void
    {
        $this->command([self::agendaPoints(1)])->execute([]);

        $agendaPoint = $this->em->find(AgendaPoint::class, self::agendaPointId(1));

        self::assertNotNull($agendaPoint);
        self::assertNull($agendaPoint->getActivity());
        self::assertSame(self::ACTIVITY_ID, $agendaPoint->getActivitySourceId());
    }

    public function testMaxStopsWithoutFurtherRequests(): void
    {
        $requests = [];
        $tester = $this->command([self::agendaPoints(5)], $requests);
        $tester->execute(['--max' => 2, '--top' => 5]);

        self::assertCount(1, $requests, 'No request may follow once --max is hit.');
        self::assertSame(2, $this->em->getRepository(AgendaPoint::class)->count([]));
        self::assertStringContainsString('Reached max of 2', $tester->getDisplay());
    }

    public function testApiErrorReturnsFailureAndImportsNothing(): void
    {
        $tester = $this->command([new MockResponse('{}', ['http_code' => 500])]);
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(0, $this->em->getRepository(AgendaPoint::class)->count([]));
    }
}
