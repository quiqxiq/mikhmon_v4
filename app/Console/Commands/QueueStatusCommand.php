<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Database\Database;
use App\Queue\Queue;
use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class QueueStatusCommand extends Command
{
    protected static $defaultName = 'queue:status';

    protected function configure(): void
    {
        $this->setDescription('Print queue counters as JSON');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $queue = new Queue(new Database(Config::dbPath()));
        $output->writeln(json_encode($queue->counts(), JSON_UNESCAPED_SLASHES) ?: '{}');
        return Command::SUCCESS;
    }
}
