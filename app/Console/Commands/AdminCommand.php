<?php

namespace App\Console\Commands;

use App\Support\AdminAccount;
use App\Support\Audit;
use Illuminate\Console\Command;
use InvalidArgumentException;

class AdminCommand extends Command
{
    protected $signature = 'clinic:admin';

    protected $description = 'Create or update the super admin account from CLINIC_ADMIN_* in .env';

    public function handle(): int
    {
        if (($code = AdminAccount::rerunWithFreshSettings('clinic:admin')) !== null) {
            return $code;
        }
        Audit::disable();
        try {
            $r = AdminAccount::apply();
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($r['created'] ? 'Super admin created.' : 'Super admin updated from .env.');
        $this->line('  Email:    '.$r['email']);
        $this->line('  Password: '.$r['password'].($r['generated'] ? '   (generated, saved as CLINIC_ADMIN_PASSWORD in .env)' : '   (CLINIC_ADMIN_PASSWORD in .env)'));

        return self::SUCCESS;
    }
}
