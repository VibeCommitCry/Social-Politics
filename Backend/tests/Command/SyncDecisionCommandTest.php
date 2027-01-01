<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\SyncDecisionCommand;
use App\Entity\Decision;
use App\Tests\Support\DatabaseTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class SyncDecisionCommandTest extends DatabaseTestCase
{
    /**
     * @return list<array<string, string>>
     */
    private static function decisions(int $count, int $offset = 0): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = [
                'Id' => sprintf('d0000000-0000-4000-8000-%012d', $offset + $i),
                'Agendapunt_Id' => self::AGENDA_ITEM_ID,
            ];
        }

        return $rows;
    }

    public function testImportsEveryDecisionAcrossPages(): void
    {
        $requests = [];
        $command = new SyncDecisionCommand(
            $this->resumableSync($this->apiProvider([self::decisions(2), self::decisions(1, 2)], $requests)),
            $this->importerService(),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--top' => 2]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertSame(3, $this->em->getRepository(Decision::class)->count([]));
        self::assertCount(2, $requests);
        self::assertSame(['0', '2'], array_column($requests, '$skip'));
        self::assertStringContainsString('3 total', $tester->getDisplay());
    }

    public function testStopsAtMaxEvenMidPage(): void
    {
        $requests = [];
        $command = new SyncDecisionCommand(
            $this->resumableSync($this->apiProvider([self::decisions(5), self::decisions(5, 5)], $requests)),
            $this->importerService(),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--top' => 5, '--max' => 3]);

        self::assertSame(3, $this->em->getRepository(Decision::class)->count([]));
        self::assertCount(1, $requests);
        self::assertStringContainsString('Reached max of 3', $tester->getDisplay());
    }

    public function testSinceOptionFiltersOnModificationDateOnEveryPage(): void
    {
        $requests = [];
        $command = new SyncDecisionCommand(
            $this->resumableSync($this->apiProvider([self::decisions(2), []], $requests)),
            $this->importerService(),
        );
        $tester = new CommandTester($command);
        $tester->execute(['--top' => 2, '--since' => '2026-06-01']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertCount(2, $requests);
        foreach ($requests as $request) {
            // Midnight in Amsterdam, sent as UTC.
            self::assertStringContainsString('GewijzigdOp ge 2026-05-31T22:00:00Z', $request['$filter']);
        }
    }

    public function testWithoutSinceOptionThereIsNoDateCondition(): void
    {
        $requests = [];
        $command = new SyncDecisionCommand($this->resumableSync($this->apiProvider([[]], $requests)), $this->importerService());
        new CommandTester($command)->execute([]);

        self::assertCount(1, $requests);
        self::assertStringNotContainsString('GewijzigdOp ge', $requests[0]['$filter']);
    }

    #[TestWith([''])]
    #[TestWith(['yesterday'])]
    #[TestWith(['01-06-2026'])]
    #[TestWith(['2026-02-30'])]
    public function testInvalidSinceOptionIsRejectedWithoutRequests(string $since): void
    {
        $requests = [];
        $command = new SyncDecisionCommand($this->resumableSync($this->apiProvider([[]], $requests)), $this->importerService());
        $tester = new CommandTester($command);
        $tester->execute(['--since' => $since]);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertSame([], $requests);
        self::assertStringContainsString('YYYY-MM-DD', $tester->getDisplay());
    }

    public function testApiErrorReturnsFailureAndImportsNothing(): void
    {
        $command = new SyncDecisionCommand(
            $this->resumableSync($this->apiProvider([new \Symfony\Component\HttpClient\Response\MockResponse('{}', ['http_code' => 500])])),
            $this->importerService(),
        );
        $tester = new CommandTester($command);
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame(0, $this->em->getRepository(Decision::class)->count([]));
    }
}
