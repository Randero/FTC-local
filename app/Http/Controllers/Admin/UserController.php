<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->with('role', 'assignedClass', 'assignedHouse')->where('school_id', $request->user()->school_id)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->query('q').'%')->orWhere('email', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('role'), fn ($q) => $q->where('role_id', $request->query('role')))
            ->when($request->filled('status'), fn ($q) => $request->query('status') === 'locked' ? $q->where('locked_until', '>', now()) : $q->where('status', $request->query('status')))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::query()->orderBy('name')->pluck('name', 'id')]);
    }

    public function create(): View
    {
        return view('admin.users.form', $this->formData(new User(['status' => 'active'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $temp = $this->tempPassword();
        $user = User::create($data + [
            'school_id' => $request->user()->school_id, 'password' => $temp, 'must_change_password' => true, 'status' => 'active', 'password_changed_at' => now(),
        ]);

        return redirect()->route('users.index')->with('success', "Account created for {$user->name}.")
            ->with('temp_password', ['name' => $user->name, 'email' => $user->email, 'password' => $temp]);
    }

    public function edit(User $user): View
    {
        $this->sameSchool($user);

        return view('admin.users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->sameSchool($user);
        $data = $this->validated($request, $user);

        // never leave the school without a super admin
        if ($user->isSuperAdmin() && (int) $data['role_id'] !== $user->role_id && $this->superAdmins() <= 1) {
            return back()->withInput()->withErrors(['role_id' => 'This is the only super admin. Make someone else a super admin first.']);
        }
        $user->update($data);

        return redirect()->route('users.index')->with('success', 'Account updated.');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->sameSchool($user);
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot suspend your own account.');
        }
        if ($user->isSuperAdmin() && $this->superAdmins() <= 1) {
            return back()->with('error', 'This is the only super admin.');
        }
        $user->update(['status' => 'suspended']);
        // end their open sessions straight away
        \DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', "{$user->name} was suspended and signed out.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->sameSchool($user);
        $user->update(['status' => 'active']);

        return back()->with('success', "{$user->name} can sign in again.");
    }

    public function unlock(User $user): RedirectResponse
    {
        $this->sameSchool($user);
        $user->forceFill(['locked_until' => null, 'failed_login_attempts' => 0])->save();

        return back()->with('success', 'Account unlocked.');
    }

    public function resetPassword(User $user): RedirectResponse
    {
        $this->sameSchool($user);
        $temp = $this->tempPassword();
        $user->forceFill(['password' => $temp, 'must_change_password' => true, 'password_changed_at' => now(), 'locked_until' => null, 'failed_login_attempts' => 0])->save();
        \DB::table('sessions')->where('user_id', $user->id)->delete();
        Audit::record('update', $user, "Password reset for {$user->name}");

        return back()->with('success', "Password reset for {$user->name}.")->with('temp_password', ['name' => $user->name, 'email' => $user->email, 'password' => $temp]);
    }

    // ------------------------------------------------------------------ helpers
    protected function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::query()->orderBy('name')->get(),
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id')->all(),
            'houses' => House::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    protected function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role_id' => ['required', Rule::exists('roles', 'id')->where('school_id', $request->user()->school_id)],
            'assigned_class_id' => ['nullable', 'exists:school_classes,id'],
            'assigned_house_id' => ['nullable', 'exists:houses,id'],
        ]);
    }

    protected function sameSchool(User $user): void
    {
        abort_unless($user->school_id === auth()->user()->school_id, 404);
    }

    protected function superAdmins(): int
    {
        return User::query()->where('status', 'active')->whereHas('role', fn ($r) => $r->where('slug', 'super_admin'))->count();
    }

    /** A temporary password that meets the password rules; the person must change it at first sign-in. */
    protected function tempPassword(): string
    {
        $pick = fn (string $set, int $n) => collect(range(1, $n))->map(fn () => $set[random_int(0, strlen($set) - 1)])->implode('');
        $pw = $pick('ABCDEFGHJKLMNPQRSTUVWXYZ', 3).$pick('abcdefghijkmnpqrstuvwxyz', 5).$pick('23456789', 3).$pick('!@#$%&*?', 2);

        return str_shuffle($pw);
    }
}
