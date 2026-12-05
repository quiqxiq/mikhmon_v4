<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\DatabaseTools;
use App\Database\Migrator;
use App\Repositories\SessionRepository;
use App\Services\Session\LegacyConfigImporter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Import the legacy bootstrap/legacy/config.php `$data` array into SQLite:
 * router sessions (username/host/password/settings) and the admin account.
 */
final class DbImportConfigCommand extends Command
{
    protected static $defaultName = 'db:import-config';

    protected function configure(): void
    {
        $this->setDescription('Import router sessions and admin credentials from a legacy config.php')
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'Path to the legacy config.php', 'bootstrap/legacy/config.php')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Parse/report only, write nothing')
            ->addOption('overwrite', null, InputOption::VALUE_NONE, 'Update sessions/admin that already exist')
            ->addOption('no-backup', null, InputOption::VALUE_NONE, 'Do not create a database backup before writing')
            ->addOption('json', null, InputOption::VALUE_NONE, 'JSON output');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $from = (string)$input->getOption('from');
        if (!is_file($from) && $from === 'bootstrap/legacy/config.php') {
            $from = dirname(__DIR__, 3) . '/bootstrap/legacy/config.php';
        }
        if (!is_file($from)) {
            $io->error('config.php tidak ditemukan: ' . $from);
            return Command::FAILURE;
        }

        $db = mikhmon_database();
        $migrator = new Migrator($db);
        if (!$migrator->isCurrent()) {
            $io->error('Schema database belum dimigrasi. Jalankan: php bin/mikhmon db:migrate --backup');
            return Command::FAILURE;
        }

        $importer = new LegacyConfigImporter(new SessionRepository($db));
        try {
            $plan = $importer->parse($from);
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            return Command::FAILURE;
        }

        $dryRun = (bool)$input->getOption('dry-run');
        $overwrite = (bool)$input->getOption('overwrite');
        $sessionNames = [];
        foreach ($plan['sessions'] as $row) {
            if (is_array($row) && isset($row['name'])) {
                $sessionNames[] = (string)$row['name'];
            }
        }

        if ($dryRun) {
            if ((bool)$input->getOption('json')) {
                $output->writeln(json_encode([
                    'from' => $from,
                    'dry_run' => true,
                    'admin_found' => $plan['admin'] !== null,
                    'sessions' => $sessionNames,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            } else {
                $io->title('Dry run — config.php');
                $io->writeln('Admin ditemukan: ' . ($plan['admin'] !== null ? 'ya' : 'tidak'));
                $io->writeln('Session ditemukan: ' . count($sessionNames));
                foreach ($sessionNames as $name) {
                    $io->writeln(' - ' . $name);
                }
                $io->note('Tidak ada data yang ditulis.');
            }
            return Command::SUCCESS;
        }

        $backupPath = '';
        if (!$input->getOption('no-backup')) {
            try {
                $backupPath = DatabaseTools::backup($db);
            } catch (\Throwable $e) {
                $io->warning('Backup database gagal: ' . $e->getMessage());
            }
        }

        $result = $importer->import($plan, $overwrite);

        if ((bool)$input->getOption('json')) {
            $output->writeln(json_encode([
                'from' => $from,
                'backup' => $backupPath,
                'admin_found' => $plan['admin'] !== null,
                'result' => $result,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $io->success(sprintf(
                'Import selesai: session baru %d, diperbarui %d, dilewati %d; admin %s.',
                $result['inserted'],
                $result['updated'],
                $result['skipped'],
                $result['admin_imported'] ? 'diimpor' : ($result['admin_skipped'] ? 'sudah ada (dilewati)' : 'tidak ada'),
            ));
            if ($backupPath !== '') {
                $io->writeln('Backup database: ' . $backupPath);
            }
            foreach ($result['sessions'] as $name) {
                $io->writeln(' - ' . $name);
            }
            foreach ($result['errors'] as $error) {
                $io->warning($error);
            }
        }

        return empty($result['errors']) ? Command::SUCCESS : Command::FAILURE;
    }
}
