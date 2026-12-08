<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Arm;
use App\Models\Hostel;
use App\Models\House;
use App\Models\Permission;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\Seeder;

/** School profile, academic structure, permissions, roles and the first super admin. */
class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->first() ?? (new School)->forceFill([
            'name' => 'Sample Secondary School',
            'short_name' => 'SSS',
            'motto' => 'Knowledge, Character, Service',
            'address' => '1 School Road, Your Town, Nigeria',
            'phone' => '+234 800 000 0000',
            'email' => 'clinic@school.example',
            'principal_name' => 'The Principal',
            'letterhead_note' => 'School Health Clinic',
        ]);
        $school->save();
        $sid = $school->id;

        // Permissions (remember which ones are new, so an upgrade adds them to existing roles without undoing edits)
        $knownPermissions = Permission::query()->pluck('key')->all();
        foreach (Permissions::groups() as $group => $perms) {
            foreach ($perms as $key => $label) {
                Permission::query()->updateOrCreate(['key' => $key], ['group' => $group, 'label' => $label]);
            }
        }

        // Roles
        $newPermissions = array_diff(Permissions::keys(), $knownPermissions);
        foreach (Permissions::roles() as $slug => $def) {
            $role = Role::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $sid, 'slug' => $slug],
                ['name' => $def['name'], 'description' => $def['description'], 'is_system' => true]
            );
            $keys = $def['permissions'] ?? Permissions::keys();
            if ($role->wasRecentlyCreated) {
                $role->permissions()->sync(Permission::query()->whereIn('key', $keys)->pluck('id'));
            } else {
                // existing role: never reset what the school has customised, only add permissions introduced by this version
                $role->permissions()->syncWithoutDetaching(Permission::query()->whereIn('key', array_intersect($keys, $newPermissions))->pluck('id'));
            }
        }

        // Academic structure
        $year = (int) now()->format('Y');
        $startYear = now()->month >= 9 ? $year : $year - 1;
        $session = AcademicSession::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $sid, 'name' => $startYear.'/'.($startYear + 1)],
            ['starts_on' => "$startYear-09-08", 'ends_on' => ($startYear + 1).'-07-25', 'is_current' => true]
        );
        $terms = [
            ['First Term', "$startYear-09-08", "$startYear-12-18"],
            ['Second Term', ($startYear + 1).'-01-12', ($startYear + 1).'-04-03'],
            ['Third Term', ($startYear + 1).'-04-27', ($startYear + 1).'-07-25'],
        ];
        foreach ($terms as [$name, $from, $to]) {
            Term::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $sid, 'academic_session_id' => $session->id, 'name' => $name],
                ['starts_on' => $from, 'ends_on' => $to, 'is_current' => now()->between($from, $to)]
            );
        }

        // Classes, arms, houses and hostels: created once on a brand-new install from the CLINIC_* lists in .env.
        // After that they belong to the school (edit them in Administration > Master lists); re-running setup never brings back what was removed.
        if (! SchoolClass::withoutGlobalScopes()->where('school_id', $sid)->exists()) {
            $list = fn (string $key) => collect(explode(',', (string) config("clinic.install.$key")))->map(fn ($v) => trim($v))->filter()->unique()->values();

            $names = $list('classes')->all();
            $created = [];
            foreach ($names as $i => $n) {
                $created[$n] = SchoolClass::withoutGlobalScopes()->create(['school_id' => $sid, 'name' => $n, 'level' => $i + 1, 'is_final' => $i === count($names) - 1]);
            }
            foreach ($names as $i => $n) {
                if (isset($names[$i + 1])) {
                    $created[$n]->update(['next_class_id' => $created[$names[$i + 1]]->id]);
                }
            }
            foreach ($list('arms') as $arm) {
                Arm::withoutGlobalScopes()->firstOrCreate(['school_id' => $sid, 'name' => $arm]);
            }
            foreach ($list('houses') as $house) {
                House::withoutGlobalScopes()->firstOrCreate(['school_id' => $sid, 'name' => $house]);
            }
            foreach ($list('hostels') as $hostel) {
                Hostel::withoutGlobalScopes()->firstOrCreate(['school_id' => $sid, 'name' => $hostel], ['gender' => 'mixed']);
            }
        }

        // First super admin (must change the password at first sign-in)
        $superRoleId = Role::withoutGlobalScopes()->where('school_id', $sid)->where('slug', 'super_admin')->value('id');
        $admin = User::query()->firstOrNew(['email' => 'admin@clinic.local']);
        if (! $admin->exists && ! User::withoutGlobalScopes()->withTrashed()->where('role_id', $superRoleId)->exists()) {
            $admin->forceFill([
                'school_id' => $sid,
                'role_id' => Role::withoutGlobalScopes()->where('school_id', $sid)->where('slug', 'super_admin')->value('id'),
                'name' => 'System Administrator',
                'job_title' => 'Super admin',
                'password' => config('clinic.seed_password'),
                'status' => 'active',
                'must_change_password' => true,
                'password_changed_at' => now(),
            ])->save();
        }
    }
}
