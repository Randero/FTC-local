<?php

namespace App\Http\Controllers;

use App\Models\SickbayAdmission;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "Seen at clinic" notices for class teachers and house masters: who was seen, when, and whether they
 * returned to class or went home. No diagnosis, no clinical notes, no restricted visits.
 */
class NoticeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $days = in_array((int) $request->query('days', 1), [1, 3, 7, 14], true) ? (int) $request->query('days', 1) : 1;

        return view('notices.index', [
            'notices' => $this->noticesFor($user, today()->subDays($days - 1)),
            'inSickBay' => $this->sickBayFor($user),
            'days' => $days,
            'scope' => $user->assignedClass?->name ?? $user->assignedHouse?->name ?? 'all classes',
        ]);
    }

    public function todayFor(User $user): Collection
    {
        return $this->noticesFor($user, today());
    }

    protected function noticesFor(User $user, $from): Collection
    {
        return Visit::query()->with('patient.schoolClass', 'patient.arm', 'patient.house', 'excuseSlips')
            ->whereNull('restricted_category')->where('status', 'completed')->whereDate('arrived_at', '>=', $from)
            ->whereHas('patient', fn ($p) => $this->scope($p, $user))
            ->orderByDesc('arrived_at')->get();
    }

    protected function sickBayFor(User $user): Collection
    {
        return SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm', 'bed.ward')->where('status', 'admitted')
            ->whereHas('patient', fn ($p) => $this->scope($p, $user))->orderBy('admitted_at')->get();
    }

    /** Teachers see their own class, house masters their own house; principals see everyone. */
    protected function scope($patientQuery, User $user): void
    {
        $patientQuery->where(function ($q) use ($user) {
            if ($user->assigned_class_id) {
                $q->where('school_class_id', $user->assigned_class_id);
            } elseif ($user->assigned_house_id) {
                $q->where('house_id', $user->assigned_house_id);
            }
        });
    }
}
