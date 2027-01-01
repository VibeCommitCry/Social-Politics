<?php

declare(strict_types=1);

namespace App\Command;

use App\Api\Odata\Filter\GovermentCaseFilter;
use App\Dto\DecisionDto;
use App\Dto\GovermentCaseDto;
use App\Enum\GovermentCaseField;
use App\Service\ImporterService;
use App\Service\ResumableSync;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:case', description: 'Sync Zaak of the current parliament via OData')]
final class SyncGovermentCaseCommand extends Command
{
    use ReadsIntOptions;

    private const CASECLASS = GovermentCaseDto::class;
    private const DECISIONCLASS = DecisionDto::class;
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
            ->addOption('skip', null, InputOption::VALUE_REQUIRED, 'Enable OData pagination offset skipping', true)
            ->addOption('max', null, InputOption::VALUE_REQUIRED, 'Maximum total records to sync in this run', 500);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $max = $this->intOption($input, 'max') ?? 500;

        $top = $this->intOption($input, 'top') ?? 250;

        $caseImporter = $this->importerService->importerForDto(self::CASECLASS);
        $decisionImporter = $this->importerService->importerForDto(self::DECISIONCLASS);

        try {
            $count = $this->sync->run(
                name: 'case',
                filter: fn(?DateTimeImmutable $modifiedSince, int $skip) => new GovermentCaseFilter(
                    top: $top,
                    orderBy: GovermentCaseField::ModifiedOn->value,
                    orderDirection: 'asc',
                    room: 'Tweede Kamer',
                    expandDecisions: true,
                    startedSince: $this->sync->parliamentStart(),
                    modifiedSince: $modifiedSince,
                    skip: $skip,
                ),
                import: static function (GovermentCaseDto $dto) use ($caseImporter, $decisionImporter) {
                    $caseImporter->import($dto);

                    foreach ($dto->decisions ?? [] as $decision) {
                        $decision->caseId = $dto->id;
                        $decisionImporter->import($decision);
                    }

                    return $dto->modifiedOn;
                },
                max: $max,
                output: $output,
                paginate: (bool) $input->getOption('skip'),
            );

            $output->writeln("Zaak sync done. {$count} total.");
        } catch (\Throwable $e) {
            $output->writeln('<error>Zaak sync failed: ' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
