<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Odata\Filter\AgendaPointFilter;
use App\Dto\AgendaPointDto;
use App\Service\ImporterService;
use App\Service\ResumableSync;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:agendapoint', description: 'Sync Tweede Kamer Agendapunt of the current parliament via OData')]
final class SyncAgendaPointCommand extends Command
{
    use ReadsIntOptions;

    private const DTOCLASS = AgendaPointDto::class;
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
            ->addOption('max', null, InputOption::VALUE_REQUIRED, 'Maximum total records to sync in this run', 500);

    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $max = $this->intOption($input, 'max') ?? 500;

        $top = $this->intOption($input, 'top') ?? 250;
        $importer = $this->importerService->importerForDto(self::DTOCLASS);

        try {
            $count = $this->sync->run(
                name: 'agendapoint',
                filter: fn(?DateTimeImmutable $modifiedSince, int $skip) => new AgendaPointFilter(
                    top: $top,
                    room: 'Tweede Kamer',
                    activitySince: $this->sync->parliamentStart(),
                    modifiedSince: $modifiedSince,
                    skip: $skip,
                    oldestChangeFirst: true,
                ),
                import: static function (AgendaPointDto $dto) use ($importer) {
                    $importer->import($dto);

                    return $dto->modifiedOn;
                },
                max: $max,
                output: $output,
            );

            $output->writeln("AgendaPoint sync done. {$count} total.");
        } catch (\Throwable $e) {
            $output->writeln('<error>AgendaPoint sync failed: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
