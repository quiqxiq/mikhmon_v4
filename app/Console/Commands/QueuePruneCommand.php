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

final class QueuePruneCommand extends Command
{
    protected static $defaultName = 'queue:prune';

    protected function configure(): void
    {
        $this
            ->setDescription('Delete failed_jobs older than N days')
            ->addOption('days', null, InputOption::VALUE_REQUIRED, 'Retention in days', '7');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $queue = new Queue(new Database(Config::dbPath()));
        $deleted = $queue->pruneFailed((int)$input->getOption('days'));
        $io->success(sprintf('Deleted %d failed job(s).', $deleted));
        return Command::SUCCESS;
    }
}
