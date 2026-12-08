<?php

namespace App\Support;

use App\Models\Role;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

/** Creates or updates the super admin account from the CLINIC_ADMIN_* settings in .env. */
class AdminAccount
{
    /**
     * When settings are cached, .env edits are ignored by this process. Clear the cache and run the same command again
     * in a fresh process so the new values are read. Returns the exit code, or null when nothing needed doing.
     */
    public static function rerunWithFreshSettings(string $arguments): ?int
    {
        if (! app()->configurationIsCached()) {
            return null;
        }
        Artisan::call('config:clear');
        passthru('"'.PHP_BINARY.'" "'.base_path('artisan').'" '.$arguments, $code);

        return $code;
    }

    public static function passwordProblem(string $password): ?string
    {
        return Validator::make(['p' => $password], ['p' => [Password::min(10)->mixedCase()->numbers()->symbols()]])->errors()->first('p') ?: null;
    }

    /** A strong password that is safe to keep in .env and to type on the Windows command line. */
    public static function generatePassword(): string
    {
        $pick = fn (string $set, int $n) => array_map(fn () => $set[random_int(0, strlen($set) - 1)], range(1, $n));
        $chars = array_merge($pick('ABCDEFGHJKLMNPQRSTUVWXYZ', 5), $pick('abcdefghijkmnopqrstuvwxyz', 6), $pick('23456789', 4), $pick('!@#*-_+=?', 2));
        shuffle($chars);

        return implode('', $chars);
    }

    /** @return array{user: User, email: string, password: string, generated: bool, created: bool} */
    public static function apply(): array
    {
        $cfg = config('clinic.install');
        $email = strtolower(trim((string) ($cfg['admin_email'] ?? '')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('CLINIC_ADMIN_EMAIL in .env is not a valid email address.');
        }

        $password = (string) ($cfg['admin_password'] ?? '');
        $generated = $password === '';
        if (! $generated && $problem = self::passwordProblem($password)) {
            throw new InvalidArgumentException('CLINIC_ADMIN_PASSWORD in .env is too weak: '.$problem);
        }
        if ($generated) {
            $password = self::generatePassword();
            EnvFile::set('CLINIC_ADMIN_PASSWORD', $password);
        }

        $roleId = Role::withoutGlobalScopes()->where('slug', 'super_admin')->value('id');
        $admin = User::withoutGlobalScopes()->withTrashed()->where('email', $email)->first()
            ?? User::withoutGlobalScopes()->where('role_id', $roleId)->orderBy('id')->first()
            ?? new User;
        $created = ! $admin->exists;

        $admin->forceFill([
            'school_id' => School::withoutGlobalScopes()->value('id'),
            'role_id' => $roleId,
            'name' => trim((string) ($cfg['admin_name'] ?? '')) ?: 'System Administrator',
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'must_change_password' => false,
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'deleted_at' => null,
        ])->save();

        return ['user' => $admin, 'email' => $email, 'password' => $password, 'generated' => $generated, 'created' => $created];
    }
}
