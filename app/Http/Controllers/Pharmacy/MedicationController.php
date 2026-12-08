<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\MedicationAdministration;
use App\Models\MedicationSchedule;
use App\Models\Patient;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Supervised medication for boarders and sick-bay patients: scheduled doses with a given / missed / refused log. */
class MedicationController extends Controller
{
    public function round(Request $request): View
    {
        $date = $request->query('date', today()->toDateString());
        $doses = MedicationAdministration::query()->with('patient.schoolClass', 'patient.arm', 'patient.allergies', 'schedule.item', 'giver')
            ->whereDate('scheduled_at', $date)
            ->whereHas('schedule', fn ($s) => $s->where('is_active', true))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('scheduled_at')->orderBy('patient_id')->get();

        $prefill = $request->filled('patient') ? Patient::query()->with('schoolClass', 'arm')->find($request->query('patient')) : null;

        return view('pharmacy.medication.round', [
            'date' => $date,
            'groups' => $doses->groupBy(fn ($d) => $d->scheduled_at->format('H:i')),
            'stats' => [
                'pending' => $doses->where('status', 'pending')->count(),
                'overdue' => $doses->filter->isOverdue()->count(),
                'given' => $doses->where('status', 'given')->count(),
                'missed' => $doses->whereIn('status', ['missed', 'refused'])->count(),
            ],
            'schedules' => MedicationSchedule::query()->with('patient.schoolClass', 'patient.arm')->where('is_active', true)->whereDate('ends_on', '>=', today())->orderBy('ends_on')->get(),
            'prefill' => $prefill?->pickerPayload(),
            'prefillDrug' => $request->query('drug'),
            'prefillSource' => $request->query('source', 'clinic'),
            'drugs' => Item::query()->active()->where('type', 'drug')->orderBy('generic_name')->get()->map(fn ($i) => $i->display_name)->all(),
        ]);
    }

    public function record(Request $request, MedicationAdministration $dose): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Lists::medicationStatuses()))], 'note' => ['nullable', 'string', 'max:255']]);
        abort_if(in_array($data['status'], ['missed', 'refused'], true) && blank($data['note'] ?? null), 422, 'Write a short reason when a dose is missed or refused.');

        $dose->update($data + ['administered_at' => now(), 'administered_by' => $request->user()->id]);

        return back()->with($data['status'] === 'given' ? 'success' : 'warning', ucfirst($data['status']).': '.$dose->schedule->drug_name.' for '.$dose->patient->first_name.'.');
    }

    public function storeSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'drug_name' => ['required', 'string', 'max:150'],
            'dose' => ['required', 'string', 'max:100'],
            'route' => ['required', 'string', 'max:20'],
            'times' => ['required', 'string', 'max:100'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'source' => ['required', Rule::in(['clinic', 'home'])],
            'instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $times = collect(preg_split('/[\s,;]+/', $data['times'], -1, PREG_SPLIT_NO_EMPTY))->filter(fn ($t) => preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $t))->map(fn ($t) => str_pad($t, 5, '0', STR_PAD_LEFT))->unique()->sort()->values();
        if ($times->isEmpty()) {
            return back()->withInput()->withErrors(['times' => 'Enter dose times like 08:00, 20:00.']);
        }
        if (\Carbon\Carbon::parse($data['ends_on'])->diffInDays($data['starts_on']) > 90) {
            return back()->withInput()->withErrors(['ends_on' => 'A schedule can run for at most 90 days.']);
        }

        $patient = Patient::query()->findOrFail($data['patient_id']);
        $schedule = MedicationSchedule::create(collect($data)->except('times')->all() + [
            'times' => $times->all(), 'is_active' => true, 'created_by' => $request->user()->id,
            'sickbay_admission_id' => $patient->admissions()->where('status', 'admitted')->value('id'),
        ]);
        $schedule->generateDoses();

        return redirect()->route('medication.round')->with('success', "Schedule created for {$patient->first_name}: {$schedule->administrations()->count()} doses.");
    }

    public function stopSchedule(MedicationSchedule $schedule): RedirectResponse
    {
        $schedule->update(['is_active' => false]);
        $schedule->administrations()->where('status', 'pending')->where('scheduled_at', '>', now())->delete();

        return back()->with('success', 'Schedule stopped. Future doses were removed; doses already logged are kept.');
    }
}
