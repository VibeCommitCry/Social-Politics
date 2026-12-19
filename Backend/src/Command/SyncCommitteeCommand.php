<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Odata\Filter\CommitteeFilter;
use App\Enum\CommitteeField;
use App\Service\SyncService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:committee', description: 'Sync all Commissie (including inactive ones) via OData')]
final class SyncCommitteeCommand extends Command
{
    use ReadsIntOptions;

    public function __construct(
        private SyncService $syncService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('top', null, InputOption::VALUE_REQUIRED, 'Page size', 250)
            ->addOption('max', null, InputOption::VALUE_REQUIRED, 'Maximum total records to sync in this run (default: all)', null);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Ordered by Id so $skip pagination is stable.
        $filter = new CommitteeFilter(
            top: $this->intOption($input, 'top') ?? 250,
            orderBy: CommitteeField::Id,
            withSkip: true,
        );

        try {
            $count = $this->syncService->run($filter, $this->intOption($input, 'max') ?? PHP_INT_MAX, $output);
            $output->writeln("Committee sync done. {$count} total.");
        } catch (\Throwable $e) {
            $output->writeln('<error>Committee sync failed: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
