<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Database;
use App\Queue\Queue;
use App\Queue\Scheduler;
use App\Queue\Worker;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Single cron entry for cPanel:
 *
 *   * * * * * /usr/local/bin/php /home/USER/mikhmon/bin/mikhmon cron:run
 *             >> /home/USER/mikhmon/storage/logs/cron.log 2>&1
 *
 * Runs due scheduled jobs and then drains the queue with a time budget so two
 * overlapping cron runs cannot pile up.
 */
final class CronRunCommand extends Command
{
    protected static $defaultName = 'cron:run';

    protected function configure(): void
    {
        $this
            ->setDescription('Run due scheduled jobs and drain the queue (single cron entry)')
            ->addOption('max-time', null, InputOption::VALUE_REQUIRED, 'Worker time budget in seconds', '55')
            ->addOption('queue', null, InputOption::VALUE_REQUIRED, 'Comma separated queues', 'sync,default');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $queue = new Queue(new Database(Config::dbPath()));
        $scheduler = new Scheduler($queue);
        $scheduled = $scheduler->runDue();
        if ($scheduled !== []) {
            $io->writeln('Scheduled: ' . implode(', ', $scheduled));
        }

        $logger = static function (string $message) use ($io): void {
            $io->writeln('[' . date('H:i:s') . '] ' . $message);
        };
        $worker = new Worker($queue, $logger);
        $stats = $worker->work([
            'queues' => (string)$input->getOption('queue'),
            'max_time' => (int)$input->getOption('max-time'),
        ]);

        if ($stats['locked']) {
            $io->writeln('Another worker is running; skipped.');
            return Command::SUCCESS;
        }
        $io->writeln(json_encode([
            'scheduled' => $scheduled,
            'processed' => $stats['processed'],
            'failed' => $stats['failed'],
            'stopped' => $stats['stopped'],
        ], JSON_UNESCAPED_SLASHES) ?: '{}');
        return Command::SUCCESS;
    }
}
