<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DutyRoster;
use App\Models\User;
use App\Support\Lists;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Weekly duty roster for nurses and doctors. */
class RosterController extends Controller
{
    public function index(Request $request): View
    {
        $monday = ($request->filled('week') ? Carbon::parse($request->query('week')) : today())->startOfWeek();
        $days = collect(range(0, 6))->map(fn ($i) => $monday->copy()->addDays($i));
        $duties = DutyRoster::query()->with('user.role')->whereBetween('duty_date', [$monday->format('Y-m-d'), $monday->copy()->addDays(6)->format('Y-m-d')])->orderBy('duty_date')->get()->groupBy(fn ($d) => $d->duty_date->format('Y-m-d'));

        return view('admin.roster', [
            'monday' => $monday, 'days' => $days, 'duties' => $duties,
            'onDuty' => DutyRoster::query()->with('user.role')->whereDate('duty_date', today())->get(),
            'staff' => User::query()->where('school_id', $request->user()->school_id)->where('status', 'active')->whereHas('role.permissions', fn ($p) => $p->whereIn('key', ['visits.consult', 'visits.triage', 'sickbay.manage']))->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('school_id', $request->user()->school_id)],
            'duty_date' => ['required', 'date'], 'to_date' => ['nullable', 'date', 'after_or_equal:duty_date'],
            'shift' => ['required', Rule::in(array_keys(Lists::shifts()))], 'notes' => ['nullable', 'string', 'max:150'],
        ]);

        $end = Carbon::parse($data['to_date'] ?? $data['duty_date']);
        $count = 0;
        for ($d = Carbon::parse($data['duty_date']); $d->lte($end) && $count < 62; $d->addDay()) {
            DutyRoster::query()->firstOrCreate(['user_id' => $data['user_id'], 'duty_date' => $d->format('Y-m-d'), 'shift' => $data['shift']], ['notes' => $data['notes'] ?? null]);
            $count++;
        }

        return redirect()->route('roster.index', ['week' => $data['duty_date']])->with('success', "$count duty slot".($count > 1 ? 's' : '').' added.');
    }

    public function destroy(DutyRoster $duty): RedirectResponse
    {
        $duty->delete();

        return back()->with('success', 'Duty removed.');
    }
}
