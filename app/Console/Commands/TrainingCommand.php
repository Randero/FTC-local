<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Prepares the practice copy of the clinic used to train nurses (scripts\training.bat sets it up with its own database
 * and CLINIC_TRAINING=true). It never touches the real clinic database.
 */
class TrainingCommand extends Command
{
    protected $signature = 'clinic:training {--reset : Throw the practice data away and start again with fresh sample data}';

    protected $description = 'Create or reset the practice (training) database filled with made-up students, visits and stock';

    public function handle(): int
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');

        // two independent guards: it must be started as the training copy, and its database must be a training database
        if (! config('clinic.training')) {
            $this->error('This command only works for the practice copy. Start it with scripts\\training.bat.');

            return self::FAILURE;
        }
        if (! str_contains(strtolower($database), 'training')) {
            $this->error("Refusing to continue: the database \"$database\" is not a training database.");

            return self::FAILURE;
        }

        $populated = false;
        try {
            DB::connection()->getPdo();
            $populated = Schema::hasTable('patients') && DB::table('patients')->exists();
            if ($this->option('reset') && Schema::hasTable('migrations')) {
                $this->call('db:wipe', ['--force' => true]);
                $populated = false;
            }
        } catch (Throwable) {
            // the practice database does not exist yet: the installer below creates it
        }

        if (! $populated) {
            $this->info('Preparing the practice data. The first time this takes a few minutes...');
            $code = $this->call('clinic:install', ['--demo' => true]);
            if ($code !== self::SUCCESS) {
                return $code;
            }
        }

        $this->newLine();
        $this->info('Practice accounts (password shown on the training screen):');
        foreach ([
            'nurse@clinic.local' => 'School nurse', 'doctor@clinic.local' => 'Doctor', 'pharmacy@clinic.local' => 'Pharmacist',
            'lab@clinic.local' => 'Laboratory scientist', 'records@clinic.local' => 'Records officer', 'principal@clinic.local' => 'Principal',
            'housemaster@clinic.local' => 'House master', 'teacher@clinic.local' => 'Class teacher', 'trainer@clinic.local' => 'Trainer (super admin)',
        ] as $email => $role) {
            $this->line(str_pad($email, 28).$role);
        }

        return self::SUCCESS;
    }
}
