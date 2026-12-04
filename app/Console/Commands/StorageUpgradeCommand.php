<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\StorageUpgrade as StorageUpgradeService;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class StorageUpgradeCommand extends Command
{
    protected static $defaultName = 'storage:upgrade';

    protected function configure(): void
    {
        $this
            ->setDescription('Move the legacy data/ directory to database/ + storage/ (safe, idempotent)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show what would be copied without writing')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite existing targets');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $service = new StorageUpgradeService();
        $result = $service->run(
            Config::baseDir(),
            (bool)$input->getOption('dry-run'),
            (bool)$input->getOption('force'),
        );

        $io->title('storage:upgrade');
        if ($result['dry_run']) {
            $io->note('Dry run: nothing was written.');
        }
        foreach ($result['steps'] as $step) {
            $io->writeln('  <info>+</info> ' . $step);
        }
        foreach ($result['skipped'] as $skip) {
            $io->writeln('  <comment>=</comment> skipped: ' . $skip);
        }
        foreach ($result['errors'] as $error) {
            $io->writeln('  <error>!</error> ' . $error);
        }

        if ($result['errors'] !== []) {
            $io->error('Upgrade finished with errors. The legacy data/ directory was not modified.');
            return Command::FAILURE;
        }
        if ($result['dry_run']) {
            $io->success('Dry run complete.');
            return Command::SUCCESS;
        }
        $io->success('Storage upgrade complete. Update MIKHMON_DB_PATH in .env to database/mikhmon.db (or leave it unset).');
        return Command::SUCCESS;
    }
}
