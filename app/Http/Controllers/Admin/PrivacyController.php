<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Patient;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Data-protection controls: who may open restricted categories, the confidentiality notice, and retention.
 * Aligned with the Nigeria Data Protection Act 2023: purpose limitation, consent on file, access logging and a defined retention period.
 */
class PrivacyController extends Controller
{
    public function index(Request $request): View
    {
        $years = (int) Settings::get('retention_years', 10);
        $users = User::query()->where('school_id', $request->user()->school_id)->where('status', 'active')->with('role')->orderBy('name')->get();
        $access = DB::table('user_restricted_access')->get()->groupBy('user_id')->map(fn ($g) => $g->pluck('category')->all());

        $active = Patient::query()->active()->where('type', 'student')->count();
        $withConsent = Patient::query()->active()->where('type', 'student')->whereHas('consents', fn ($c) => $c->where('type', 'treatment')->where('is_granted', true))->count();

        return view('admin.privacy', [
            'users' => $users, 'access' => $access, 'categories' => config('clinic.restricted_categories'),
            'years' => $years,
            'overdue' => Patient::query()->where('status', '!=', 'active')->whereNotNull('archived_at')->where('archived_at', '<', now()->subYears($years))->orderBy('archived_at')->limit(50)->get(),
            'overdueCount' => Patient::query()->where('status', '!=', 'active')->whereNotNull('archived_at')->where('archived_at', '<', now()->subYears($years))->count(),
            'consent' => ['active' => $active, 'with' => $withConsent, 'pct' => $active ? round($withConsent / $active * 100) : 0],
            'auditSince' => AuditLog::query()->oldest('created_at')->value('created_at'),
            'auditCount' => AuditLog::query()->count(),
            'notice' => Settings::get('confidentiality_notice'), 'footer' => Settings::get('print_footer'),
            'restrictedVisits' => \App\Models\Visit::query()->whereNotNull('restricted_category')->count(),
        ]);
    }

    public function updateAccess(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->school_id === $request->user()->school_id, 404);
        $data = $request->validate(['categories' => ['nullable', 'array'], 'categories.*' => ['in:'.implode(',', array_keys(config('clinic.restricted_categories')))]]);

        DB::table('user_restricted_access')->where('user_id', $user->id)->delete();
        foreach ($data['categories'] ?? [] as $cat) {
            DB::table('user_restricted_access')->insert(['user_id' => $user->id, 'category' => $cat]);
        }
        \App\Support\Audit::record('update', $user, "Restricted access for {$user->name}: ".(implode(', ', $data['categories'] ?? []) ?: 'none'));

        return back()->with('success', "Access updated for {$user->name}.");
    }

    public function updateNotice(Request $request): RedirectResponse
    {
        $data = $request->validate(['confidentiality_notice' => ['required', 'string', 'max:1500'], 'print_footer' => ['required', 'string', 'max:300']]);
        Settings::set('confidentiality_notice', $data['confidentiality_notice']);
        Settings::set('print_footer', $data['print_footer']);

        return back()->with('success', 'Notices saved. They appear on the login page and on every printout.');
    }
}
