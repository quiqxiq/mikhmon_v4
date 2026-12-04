<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Database;
use App\Queue\Queue;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class QueueFailedCommand extends Command
{
    protected static $defaultName = 'queue:failed';

    protected function configure(): void
    {
        $this
            ->setDescription('List failed jobs')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Rows to show', '20');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $queue = new Queue(new Database(Config::dbPath()));
        $rows = $queue->failed((int)$input->getOption('limit'));
        if ($rows === []) {
            $io->success('No failed jobs.');
            return Command::SUCCESS;
        }
        $table = [];
        foreach ($rows as $row) {
            $table[] = [
                $row['id'],
                $row['queue'],
                $row['job'],
                date('Y-m-d H:i:s', (int)$row['failed_at']),
                substr((string)$row['exception'], 0, 120),
            ];
        }
        $io->table(['ID', 'Queue', 'Job', 'Failed at', 'Exception'], $table);
        return Command::SUCCESS;
    }
}
