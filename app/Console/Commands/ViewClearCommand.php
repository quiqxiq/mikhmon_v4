<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Config;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class ViewClearCommand extends Command
{
    protected static $defaultName = 'view:clear';

    protected function configure(): void
    {
        $this->setDescription('Delete compiled Blade templates from storage/framework/views');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $directory = Config::viewsDir();
        $removed = 0;
        foreach ((array)glob($directory . '/*.php') as $file) {
            if (is_string($file) && is_file($file) && @unlink($file)) {
                $removed++;
            }
        }
        $io->success(sprintf('Cleared %d compiled view(s) in %s', $removed, $directory));
        return Command::SUCCESS;
    }
}
