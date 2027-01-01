<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:sync:all', description: 'Run all syncs in dependency order')]
class SyncAllCommand extends Command
{
    public function __construct(
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $application = $this->getApplication();
        if ($application === null) {
            throw new \LogicException('The command must be run inside a console application.');
        }

        $order = [
            'app:sync:committee', // committees referenced by the synced activities
            'app:sync:activity',  // activities referenced by the synced agenda points (vote dates)
            'app:sync:agendapoint', // agenda points referenced by the synced decisions
            'app:sync:decision',  // pulls remaining Besluit not attached to any Zaak
            'app:sync:case',      // pulls Zaak + linked Besluit
            'app:sync:fraction', // fractions referenced by the synced votes
            'app:sync:vote',      // depends on Besluit and Fractie existing
        ];

        foreach ($order as $name) {
            $output->writeln("<info>Running {$name}...</info>");
            $exitCode = $application->find($name)->run($input, $output);

            if ($exitCode !== Command::SUCCESS) {
                $output->writeln("<error>{$name} failed, aborting remaining syncs.</error>");
                return $exitCode;
            }
        }

        return Command::SUCCESS;
    }
}
