<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupCommand extends Command
{
    protected $signature = 'clinic:backup {--manual : Mark the backup as manual so it is never pruned}';

    protected $description = 'Back up the clinic database (also run daily by the scheduler)';

    public function handle(BackupService $service): int
    {
        try {
            $backup = $service->create($this->option('manual') ? 'manual' : 'auto', null, 'Scheduled daily backup');
            $this->info("Backup written: {$backup->path} ({$backup->sizeLabel()})");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
