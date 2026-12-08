<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['notice' => Settings::get('confidentiality_notice')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $user = User::query()->where('email', $data['email'])->first();
        $max = (int) Settings::get('max_login_attempts', 5);

        if ($user?->isLocked()) {
            Audit::record('login_failed', $user, 'Sign-in refused: account locked', null, null);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This account is locked after too many failed attempts. Try again after '.$user->locked_until->format('H:i').' or ask the administrator to unlock it.']);
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $left = null;
            if ($user) {
                $attempts = $user->failed_login_attempts + 1;
                if ($attempts >= $max) {
                    $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => now()->addMinutes((int) Settings::get('lockout_minutes', 15))])->saveQuietly();
                    Audit::record('login_failed', $user, "Account locked after $max failed sign-in attempts");

                    return back()->withInput($request->only('email'))
                        ->withErrors(['email' => "Too many failed attempts. The account is locked for {$this->minutes()} minutes."]);
                }
                $user->forceFill(['failed_login_attempts' => $attempts])->saveQuietly();
                $left = $max - $attempts;
                Audit::record('login_failed', $user, 'Failed sign-in attempt');
            } else {
                Audit::record('login_failed', null, 'Failed sign-in for unknown email '.$data['email']);
            }

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'These details do not match our records.'.($left !== null && $left <= 2 ? " $left attempt".($left > 1 ? 's' : '').' left before the account locks.' : '')]);
        }

        if (! $user->isActive()) {
            Audit::record('login_failed', $user, 'Sign-in refused: account suspended');

            return back()->withInput($request->only('email'))->withErrors(['email' => 'This account has been suspended. Please contact the administrator.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('last_activity', now()->timestamp);

        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
        Audit::record('login', $user, 'Signed in');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            Audit::record('logout', $user, $request->boolean('idle') ? 'Signed out automatically after inactivity' : 'Signed out');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with($request->boolean('idle') ? 'warning' : 'success', $request->boolean('idle')
            ? 'You were signed out after a period of inactivity, to keep student records safe.'
            : 'You have been signed out.');
    }

    protected function minutes(): int
    {
        return (int) Settings::get('lockout_minutes', 15);
    }
}
