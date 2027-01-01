<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Odata\Filter\ActivityFilter;
use App\Dto\ActivityDto;
use App\Service\ImporterService;
use App\Service\ResumableSync;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:activity', description: 'Sync Tweede Kamer Activiteit of the current parliament via OData')]
final class SyncActivityCommand extends Command
{
    use ReadsIntOptions;

    public function __construct(
        private ResumableSync $sync,
        private ImporterService $importerService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('top', null, InputOption::VALUE_REQUIRED, 'Page size', 250)
            ->addOption('max', null, InputOption::VALUE_REQUIRED, 'Maximum total records to sync in this run', 500)
            ->addOption('since', null, InputOption::VALUE_OPTIONAL, 'From this to to the present', null)
            ->addOption('skip', null, InputOption::VALUE_REQUIRED, 'Enable OData pagination offset skipping', true);

    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        $start = $this->sync->parliamentStart();
        $sinceOption = $input->getOption('since');
        $oneOff = is_string($sinceOption) && $sinceOption !== '';
        // --since can narrow a run, never reach back before the current parliament.
        $since = $oneOff ? max($start, new DateTimeImmutable($sinceOption)) : $start;

        $top = $this->intOption($input, 'top') ?? 250;
        $importer = $this->importerService->importerForDto(ActivityDto::class);

        try {
            $count = $this->sync->run(
                name: $oneOff ? null : 'activity',
                filter: static fn(?DateTimeImmutable $modifiedSince, int $skip) => new ActivityFilter(
                    top: $top,
                    room: 'Tweede Kamer',
                    since: $since,
                    modifiedSince: $modifiedSince,
                    skip: $skip,
                    oldestChangeFirst: true,
                ),
                import: static function (ActivityDto $dto) use ($importer) {
                    $importer->import($dto);

                    return $dto->modifiedOn;
                },
                max: $this->intOption($input, 'max') ?? 500,
                output: $output,
                paginate: (bool) $input->getOption('skip'),
            );
            $output->writeln("Activity sync done. {$count} total.");
        } catch (\Throwable $e) {
            $output->writeln('<error>Activity sync failed: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
