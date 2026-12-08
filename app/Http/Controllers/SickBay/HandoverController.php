<?php

namespace App\Http\Controllers\SickBay;

use App\Http\Controllers\Controller;
use App\Models\ShiftHandover;
use App\Models\SickbayAdmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Notes passed between day and night staff. */
class HandoverController extends Controller
{
    public function index(): View
    {
        $admitted = SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm', 'bed.ward', 'observations')->where('status', 'admitted')->orderBy('admitted_at')->get();

        return view('sickbay.handovers', [
            'handovers' => ShiftHandover::query()->with('author', 'acknowledger')->latest('handover_at')->limit(30)->get(),
            'admitted' => $admitted,
            'suggested' => $admitted->map(fn ($a) => '• '.$a->patient->full_name.' ('.($a->bed?->label ?? 'no bed').'): '.$a->reason)->implode("\n"),
            'shift' => now()->hour >= 7 && now()->hour < 19 ? 'day' : 'night',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shift' => ['required', Rule::in(['day', 'night'])],
            'notes' => ['required', 'string', 'max:5000'],
            'pending_tasks' => ['nullable', 'string', 'max:2000'],
        ]);
        ShiftHandover::create($data + ['handover_at' => now(), 'from_user_id' => $request->user()->id]);

        return back()->with('success', 'Handover note saved. The next shift can acknowledge it.');
    }

    public function acknowledge(Request $request, ShiftHandover $handover): RedirectResponse
    {
        abort_if($handover->acknowledged_at, 422);
        $handover->update(['acknowledged_by' => $request->user()->id, 'acknowledged_at' => now()]);

        return back()->with('success', 'Handover acknowledged.');
    }
}
