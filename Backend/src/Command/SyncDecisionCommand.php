<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Odata\Filter\DecisionFilter;
use App\Dto\DecisionDto;
use App\Interface\OdataInterface;
use App\Service\ImporterService;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:decision', description: 'Sync besluit from the last year via OData')]
final class SyncDecisionCommand extends Command
{
    use ReadsIntOptions;

    private const DTOCLASS = DecisionDto::class;
    public function __construct(
        private OdataInterface $apiProvider,
        private ImporterService $importerService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('top', null, InputOption::VALUE_REQUIRED, 'Page size', 250)
            ->addOption('max', null, InputOption::VALUE_REQUIRED, 'Maximum total records to sync in this run', 500)
            ->addOption('since', null, InputOption::VALUE_REQUIRED, 'Only sync decisions modified on or after this date (YYYY-MM-DD)', null);

    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $max = $this->intOption($input, 'max') ?? 500;

        $since = null;
        $sinceOption = $input->getOption('since');
        if (is_string($sinceOption)) {
            $since = DateTimeImmutable::createFromFormat('!Y-m-d', $sinceOption, new DateTimeZone('Europe/Amsterdam'));
            // The round trip rejects overflowing dates such as 2026-02-30.
            if ($since === false || $since->format('Y-m-d') !== $sinceOption) {
                $output->writeln('<error>--since must be a date in the format YYYY-MM-DD.</error>');
                return Command::INVALID;
            }
        }

        $filter = new DecisionFilter(
            top: $this->intOption($input, 'top') ?? 250,
            withSkip: true,
            modifiedSince: $since,
        );

        $importer = $this->importerService->importerForDto(self::DTOCLASS);

        try {
            $count = 0;
            foreach ($this->apiProvider->search($filter) as $dto) {
                $importer->import($dto);
                $count++;

                if ($count % 250 === 0) {
                    $output->writeln("Synced {$count} cases so far...");
                }

                if ($count >= $max) {
                    $output->writeln("Reached max of {$max}, stopping.");
                    break;
                }
            }

            $output->writeln("besluit sync done. {$count} total.");
        } catch (\Throwable $e) {
            $output->writeln('<error>besluit sync failed: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
