<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\CronRunCommand;
use App\Console\Commands\DbClearSalesCommand;
use App\Console\Commands\DbImportConfigCommand;
use App\Console\Commands\DbImportLegacyCommand;
use App\Console\Commands\DbMaintenanceCommand;
use App\Console\Commands\DbMigrateCommand;
use App\Console\Commands\OnloginRollbackCommand;
use App\Console\Commands\OnloginUpgradeCommand;
use App\Console\Commands\QueueFailedCommand;
use App\Console\Commands\QueuePruneCommand;
use App\Console\Commands\QueueRetryCommand;
use App\Console\Commands\QueueStatusCommand;
use App\Console\Commands\QueueWorkCommand;
use App\Console\Commands\StorageUpgradeCommand;
use App\Console\Commands\SyncRunCommand;
use App\Console\Commands\SyncStatusCommand;
use App\Console\Commands\SyncWorkerCommand;
use App\Console\Commands\ViewClearCommand;
use Symfony\Component\Console\Application as BaseApplication;

final class Application extends BaseApplication
{
    public function __construct()
    {
        parent::__construct('mikhmon', '1.0');
        $this->add(new DbMigrateCommand());
        $this->add(new DbMaintenanceCommand());
        $this->add(new DbImportLegacyCommand());
        $this->add(new DbImportConfigCommand());
        $this->add(new DbClearSalesCommand());
        $this->add(new SyncRunCommand());
        $this->add(new SyncWorkerCommand());
        $this->add(new StorageUpgradeCommand());
        $this->add(new ViewClearCommand());
        $this->add(new QueueWorkCommand());
        $this->add(new QueueRetryCommand());
        $this->add(new QueueFailedCommand());
        $this->add(new QueuePruneCommand());
        $this->add(new QueueStatusCommand());
        $this->add(new CronRunCommand());
        $this->add(new SyncStatusCommand());
        $this->add(new OnloginUpgradeCommand());
        $this->add(new OnloginRollbackCommand());
    }
}
