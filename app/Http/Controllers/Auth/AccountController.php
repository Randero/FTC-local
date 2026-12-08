<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.account', ['user' => $request->user(), 'minLength' => (int) Settings::get('password_min_length', 10)]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Your details were updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $min = (int) Settings::get('password_min_length', 10);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min($min)->mixedCase()->numbers()->symbols()],
        ], [
            'current_password.current_password' => 'The current password is not correct.',
            'password.different' => 'Choose a password you have not used just now.',
        ]);

        $request->user()->forceFill([
            'password' => $data['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();
        Audit::record('update', $request->user(), 'Changed own password');

        // end other sessions of this account
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Password changed.');
    }
}
