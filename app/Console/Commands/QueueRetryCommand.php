<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Database;
use App\Queue\Queue;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class QueueRetryCommand extends Command
{
    protected static $defaultName = 'queue:retry';

    protected function configure(): void
    {
        $this
            ->setDescription('Requeue failed jobs (all, or one by failed_jobs.id)')
            ->addArgument('id', InputArgument::OPTIONAL, 'failed_jobs.id');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $queue = new Queue(new Database(Config::dbPath()));
        $id = $input->getArgument('id');
        $count = $queue->retryFailed($id !== null ? (int)$id : null);
        $io->success(sprintf('Requeued %d failed job(s).', $count));
        return Command::SUCCESS;
    }
}
