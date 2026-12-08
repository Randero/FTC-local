<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Support\AdminAccount;
use App\Support\Audit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDO;
use Throwable;

class InstallCommand extends Command
{
    protected $signature = 'clinic:install
        {--demo : Also load sample students, visits and stock}
        {--refresh-school : Overwrite the school name and address with the CLINIC_SCHOOL_* values in .env}';

    protected $description = 'First-time setup from the CLINIC_* settings in .env: creates the database and tables, loads roles and master lists, and creates the super admin';

    public function handle(): int
    {
        // read .env fresh, never a stale cached copy
        if (($code = AdminAccount::rerunWithFreshSettings('clinic:install'.($this->option('demo') ? ' --demo' : '').($this->option('refresh-school') ? ' --refresh-school' : ''))) !== null) {
            return $code;
        }

        if (! $this->connect()) {
            return self::FAILURE;
        }

        $this->info('School Clinic Management System: installation');

        $this->callSilent('migrate', ['--force' => true]);
        $this->info('Database tables are ready.');

        Audit::disable();
        $this->callSilent('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        $this->info('Roles, permissions, diagnoses, vaccines, emergency protocols and the drug catalogue are loaded.');

        $this->applySchool();

        try {
            $admin = AdminAccount::apply();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($this->option('demo')) {
            $this->call('db:seed', ['--class' => 'Database\\Seeders\\DemoSeeder', '--force' => true]);
            $this->warn('Sample accounts exist (nurse@clinic.local, doctor@clinic.local, pharmacy@clinic.local and others). Remove them in Administration > Staff accounts before real use.');
        }

        $this->callSilent('storage:link');
        // precompile every page template now, so the first person to open a screen does not wait for it
        $this->callSilent('clinic:warm-views');
        if (app()->isProduction()) {
            $this->callSilent('config:cache');
            $this->callSilent('route:cache');
        }
        Audit::enable();

        $this->newLine();
        $this->info('Done.');
        $this->line('  Address:  '.config('app.url'));
        $this->line('  Email:    '.$admin['email']);
        $this->line('  Password: '.$admin['password'].'   (kept in .env as CLINIC_ADMIN_PASSWORD)');
        $this->line('Next: sign in, then open Administration > Backups and press "Back up now". Set CLINIC_BACKUP_DISK_PATH in .env to a second drive or USB disk first (see docs/DEPLOYMENT.md).');

        return self::SUCCESS;
    }

    /** Connect to MySQL, creating the empty database first if it does not exist yet. */
    private function connect(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable $e) {
            $config = config('database.connections.'.config('database.default'));
            $unknown = str_contains($e->getMessage(), '1049') || stripos($e->getMessage(), 'unknown database') !== false;
            if ($unknown && in_array($config['driver'] ?? '', ['mysql', 'mariadb'], true)) {
                try {
                    $pdo = new PDO(sprintf('mysql:host=%s;port=%s', $config['host'], $config['port']), $config['username'], $config['password'] ?? '');
                    $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.str_replace('`', '', $config['database']).'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                    DB::purge();
                    DB::connection()->getPdo();
                    $this->info('Database "'.$config['database'].'" created.');

                    return true;
                } catch (Throwable $inner) {
                    $e = $inner;
                }
            }

            $this->error('Cannot reach the database: '.$e->getMessage());
            $this->line('Check DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD in the .env file, and that WAMP is running (green icon).');

            return false;
        }
    }

    /** Put the school name from .env on a brand-new install (or when asked), never over edits made in the app. */
    private function applySchool(): void
    {
        $school = School::withoutGlobalScopes()->first();
        $cfg = config('clinic.install');
        if (! $school || blank($cfg['school_name'] ?? null)) {
            return;
        }
        if ($school->name === 'Sample Secondary School' || $this->option('refresh-school')) {
            $school->update([
                'name' => $cfg['school_name'],
                'short_name' => ($cfg['school_short'] ?? null) ?: null,
                'address' => ($cfg['school_address'] ?? null) ?: $school->address,
            ]);
        }
    }
}
