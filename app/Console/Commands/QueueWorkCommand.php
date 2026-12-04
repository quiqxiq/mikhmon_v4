<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Database;
use App\Queue\Queue;
use App\Queue\Worker;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class QueueWorkCommand extends Command
{
    protected static $defaultName = 'queue:work';

    protected function configure(): void
    {
        $this
            ->setDescription('Process queued jobs (database driver)')
            ->addOption('queue', null, InputOption::VALUE_REQUIRED, 'Comma separated queues', 'sync,default')
            ->addOption('once', null, InputOption::VALUE_NONE, 'Process a single job and exit')
            ->addOption('stop-when-empty', null, InputOption::VALUE_NONE, 'Drain the queue and exit')
            ->addOption('max-time', null, InputOption::VALUE_REQUIRED, 'Exit after N seconds (0 = unlimited)', '0')
            ->addOption('memory', null, InputOption::VALUE_REQUIRED, 'Stop when the process uses more than N MB', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $queue = new Queue(new Database(Config::dbPath()));
        $logger = static function (string $message) use ($io): void {
            $io->writeln('[' . date('H:i:s') . '] ' . $message);
        };
        $worker = new Worker($queue, $logger);
        $stats = $worker->work([
            'queues' => (string)$input->getOption('queue'),
            'once' => (bool)$input->getOption('once'),
            'stop_when_empty' => (bool)$input->getOption('stop-when-empty'),
            'max_time' => (int)$input->getOption('max-time'),
            'memory' => (int)$input->getOption('memory'),
        ]);

        if ($stats['locked']) {
            $io->warning('Another queue worker is running; nothing to do.');
            return Command::SUCCESS;
        }
        $io->success(sprintf(
            'Queue worker stopped (%s): %d processed, %d failed.',
            $stats['stopped'],
            $stats['processed'],
            $stats['failed'],
        ));
        return Command::SUCCESS;
    }
}
