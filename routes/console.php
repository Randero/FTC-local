<?php

use App\Support\Settings;
use Illuminate\Support\Facades\Schedule;

/*
| The scheduler runs once a minute from Windows Task Scheduler:  php artisan schedule:run
| (see README, "Daily backups"). The backup time is set in Administration › School and clinic settings.
*/
$backupTime = '02:00';
try {
    $backupTime = (string) Settings::get('backup_time', '02:00');
} catch (Throwable) {
    // database not reachable while the application boots (for example during install)
}

Schedule::command('clinic:backup')->dailyAt(preg_match('/^\d{1,2}:\d{2}$/', $backupTime) ? $backupTime : '02:00')->name('clinic-daily-backup')->withoutOverlapping();
