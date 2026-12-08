<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs after `auth` on every signed-in page:
 *  - signs out suspended accounts,
 *  - signs out after the configured period of inactivity (background refreshes do not count as activity),
 *  - sends people with a temporary password to the change-password page.
 */
class ClinicAccess
{
    /** Requests the browser makes by itself; they must not keep an idle session alive. */
    protected const PASSIVE = ['alerts', 'visits.queue.fragment', 'sickbay.fragment'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->isActive()) {
            return $this->signOut($request, 'Your account has been suspended. Please contact the administrator.');
        }

        $limit = max(1, (int) Settings::get('idle_timeout_minutes', 30)) * 60;
        $last = $request->session()->get('last_activity');
        if ($last && now()->timestamp - $last > $limit) {
            Audit::record('logout', $user, 'Signed out automatically after inactivity');

            return $this->signOut($request, 'You were signed out after a period of inactivity, to keep student records safe.', 'idle');
        }
        if (! $request->routeIs(...self::PASSIVE)) {
            $request->session()->put('last_activity', now()->timestamp);
        }

        if ($user->must_change_password && ! $request->routeIs('account.*', 'logout', 'ping')) {
            return redirect()->route('account.edit')->with('warning', 'Please choose a new password before you continue.');
        }

        return $next($request);
    }

    protected function signOut(Request $request, string $message, string $flag = 'error'): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->with($flag === 'idle' ? 'warning' : 'error', $message);
    }
}
