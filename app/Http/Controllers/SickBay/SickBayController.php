<?php

namespace App\Http\Controllers\SickBay;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Patient;
use App\Models\SickbayAdmission;
use App\Models\SickbayObservation;
use App\Models\Visit;
use App\Models\Vital;
use App\Models\Ward;
use App\Services\VitalsService;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SickBayController extends Controller
{
    // --------------------------------------------------------------- bed board
    public function index(Request $request): View
    {
        return view('sickbay.index', $this->boardData());
    }

    public function fragment(): View
    {
        return view('sickbay._board', $this->boardData());
    }

    protected function boardData(): array
    {
        $wards = Ward::query()->where('is_active', true)->with(['beds' => fn ($q) => $q->where('is_active', true)->orderBy('label')->with(['currentAdmission.patient.schoolClass', 'currentAdmission.patient.arm', 'currentAdmission.observations'])])->orderBy('name')->get();
        $admitted = SickbayAdmission::query()->where('status', 'admitted')->get();
        $beds = $wards->flatMap->beds;

        return [
            'wards' => $wards,
            'stats' => [
                'beds' => $beds->count(),
                'occupied' => $beds->filter(fn ($b) => $b->currentAdmission)->count(),
                'long' => $admitted->filter->isLongStay()->count(),
                'unbedded' => $admitted->whereNull('bed_id')->count(),
            ],
            'unbedded' => SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm')->where('status', 'admitted')->whereNull('bed_id')->get(),
            'hours' => (int) Settings::get('sickbay_alert_hours', 24),
        ];
    }

    // --------------------------------------------------------------- limited list
    public function status(Request $request): View
    {
        $user = $request->user();
        $admissions = SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm', 'patient.house', 'bed.ward')->where('status', 'admitted')
            ->when($user->assigned_house_id, fn ($q) => $q->whereHas('patient', fn ($p) => $p->where('house_id', $user->assigned_house_id)))
            ->when($user->assigned_class_id, fn ($q) => $q->whereHas('patient', fn ($p) => $p->where('school_class_id', $user->assigned_class_id)))
            ->orderBy('admitted_at')->get();

        return view('sickbay.status', ['admissions' => $admissions, 'hours' => (int) Settings::get('sickbay_alert_hours', 24), 'scope' => $user->assignedHouse?->name ?? $user->assignedClass?->name]);
    }

    // --------------------------------------------------------------- admissions
    public function admissions(Request $request): View
    {
        $list = SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm', 'bed.ward', 'admitter')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('admitted_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('admitted_at', '<=', $request->query('to')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('q'))))
            ->latest('admitted_at')->paginate(25)->withQueryString();

        return view('sickbay.admissions', ['admissions' => $list]);
    }

    public function create(Request $request): View
    {
        $visit = $request->filled('visit') ? Visit::query()->with('patient.schoolClass', 'patient.arm')->find($request->query('visit')) : null;
        $patient = $visit?->patient ?? ($request->filled('patient') ? Patient::query()->with('schoolClass', 'arm')->find($request->query('patient')) : null);
        if ($visit) {
            $this->guardRestricted($visit);
        }

        $beds = Bed::query()->where('is_active', true)->with('ward')->whereDoesntHave('currentAdmission')->get()
            ->sortBy(fn ($b) => $b->ward->name.$b->label)->groupBy(fn ($b) => $b->ward->name);

        return view('sickbay.admit', [
            'visit' => $visit,
            'prefill' => $patient?->pickerPayload(),
            'patientGender' => $patient?->gender,
            'beds' => $beds,
            'reason' => $visit ? trim($visit->complaint.($visit->primary_diagnosis ? ' · '.$visit->primary_diagnosis : '')) : '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'visit_id' => ['nullable', 'exists:visits,id'],
            'bed_id' => ['nullable', Rule::exists('beds', 'id')->where('school_id', $request->user()->school_id)],
            'reason' => ['required', 'string', 'max:1000'],
            'obs_interval_minutes' => ['required', 'integer', 'between:15,720'],
            'admitted_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $patient = Patient::query()->findOrFail($data['patient_id']);
        if ($patient->admissions()->where('status', 'admitted')->exists()) {
            return back()->withInput()->withErrors(['patient_id' => "{$patient->first_name} is already in the sick bay."]);
        }
        if (! empty($data['bed_id']) && SickbayAdmission::query()->where('bed_id', $data['bed_id'])->where('status', 'admitted')->exists()) {
            return back()->withInput()->withErrors(['bed_id' => 'That bed has just been taken. Choose another.']);
        }

        $admission = DB::transaction(function () use ($data, $request, $patient) {
            $a = SickbayAdmission::create([
                'admission_no' => Sequence::next('admission_no', 'ADM', 5, true),
                'patient_id' => $patient->id, 'visit_id' => $data['visit_id'] ?? null, 'bed_id' => $data['bed_id'] ?? null,
                'admitted_at' => ! empty($data['admitted_at']) ? $data['admitted_at'] : now(), 'reason' => $data['reason'],
                'admitted_by' => $request->user()->id, 'status' => 'admitted', 'obs_interval_minutes' => $data['obs_interval_minutes'],
            ]);
            if (! empty($data['visit_id'])) {
                $visit = Visit::query()->find($data['visit_id']);
                if ($visit && $visit->isOpen()) {
                    $visit->update(['outcome' => 'admitted', 'status' => 'completed', 'completed_at' => now(), 'attended_by' => $visit->attended_by ?? $request->user()->id]);
                }
            }

            return $a;
        });

        return redirect()->route('sickbay.show', $admission)->with('success', "{$patient->first_name} admitted".($admission->bed ? ' to bed '.$admission->bed->label : '').'. Record the first observation.');
    }

    public function show(Request $request, SickbayAdmission $admission): View
    {
        $admission->load('patient.schoolClass', 'patient.arm', 'patient.allergies', 'patient.conditions', 'patient.guardians', 'bed.ward', 'admitter', 'discharger', 'visit', 'observations.recorder', 'observations.vital', 'schedules');
        $patient = $admission->patient;
        Audit::view($admission, "Opened sick bay admission {$admission->admission_no}", $patient->id);

        $vitals = $admission->vitals()->get();
        $doses = \App\Models\MedicationAdministration::query()->with('schedule')->whereIn('medication_schedule_id', $admission->schedules->pluck('id'))->where('scheduled_at', '>=', $admission->admitted_at)->orderBy('scheduled_at')->get();

        return view('sickbay.show', [
            'admission' => $admission, 'patient' => $patient, 'vitals' => $vitals, 'doses' => $doses, 'ranges' => VitalsService::forAge($patient->age),
            'trend' => ['labels' => $vitals->map(fn ($v) => $v->recorded_at->format('d M H:i'))->all(), 'leftTitle' => 'Temp °C / SpO₂ %', 'rightTitle' => 'Pulse / Resp.', 'datasets' => [
                ['label' => 'Temperature °C', 'data' => $vitals->pluck('temperature_c')->all(), 'color' => 'rose'],
                ['label' => 'SpO₂ %', 'data' => $vitals->pluck('spo2')->all(), 'color' => 'teal'],
                ['label' => 'Pulse', 'data' => $vitals->pluck('pulse')->all(), 'color' => 'blue', 'axis' => 'y2'],
                ['label' => 'Resp. rate', 'data' => $vitals->pluck('resp_rate')->all(), 'color' => 'violet', 'axis' => 'y2'],
            ]],
            'freeBeds' => Bed::query()->where('is_active', true)->with('ward')->whereDoesntHave('currentAdmission')->get()->sortBy(fn ($b) => $b->ward->name.$b->label),
            'fluidIn' => (int) $admission->observations->where('observed_at', '>=', now()->subDay())->sum('fluid_intake_ml'),
            'dueAt' => $admission->nextObservationDue(),
        ]);
    }

    public function observe(Request $request, SickbayAdmission $admission): RedirectResponse
    {
        abort_unless($admission->isActive(), 422, 'This admission is closed.');
        $data = $request->validate([
            'temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'systolic' => ['nullable', 'integer', 'between:40,260'],
            'diastolic' => ['nullable', 'integer', 'between:20,160', 'required_with:systolic'],
            'pulse' => ['nullable', 'integer', 'between:20,260'],
            'resp_rate' => ['nullable', 'integer', 'between:4,80'],
            'spo2' => ['nullable', 'integer', 'between:50,100'],
            'glucose_mgdl' => ['nullable', 'numeric', 'between:10,800'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'meal' => ['nullable', Rule::in(array_keys(Lists::meals()))],
            'fluid_intake_ml' => ['nullable', 'integer', 'between:0,5000'],
            'urine_output_ml' => ['nullable', 'integer', 'between:0,5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $vitalKeys = ['temperature_c', 'systolic', 'diastolic', 'pulse', 'resp_rate', 'spo2', 'glucose_mgdl', 'pain_score'];
        $values = array_filter(collect($data)->only($vitalKeys)->all(), fn ($v) => $v !== null && $v !== '');
        $flags = VitalsService::evaluate($admission->patient->age, $values);

        DB::transaction(function () use ($admission, $data, $values, $flags, $request) {
            $vital = $values ? Vital::create(collect($data)->only(array_keys($values))->all() + [
                'patient_id' => $admission->patient_id, 'sickbay_admission_id' => $admission->id, 'visit_id' => $admission->visit_id,
                'recorded_at' => now(), 'flags' => $flags ?: null, 'recorded_by' => $request->user()->id,
            ]) : null;

            SickbayObservation::create([
                'sickbay_admission_id' => $admission->id, 'vital_id' => $vital?->id, 'observed_at' => now(),
                'meal' => $data['meal'] ?? null, 'fluid_intake_ml' => $data['fluid_intake_ml'] ?? null, 'urine_output_ml' => $data['urine_output_ml'] ?? null,
                'notes' => $data['notes'] ?? null, 'recorded_by' => $request->user()->id,
            ]);
        });

        $tone = $flags ? (VitalsService::isCritical($values) ? 'error' : 'warning') : 'success';

        return redirect()->route('sickbay.show', $admission)->with($tone, $flags ? 'Observation saved. '.collect($flags)->pluck('message')->take(2)->implode(' ') : 'Observation recorded.');
    }

    public function move(Request $request, SickbayAdmission $admission): RedirectResponse
    {
        abort_unless($admission->isActive(), 422);
        $data = $request->validate(['bed_id' => ['required', Rule::exists('beds', 'id')->where('school_id', $request->user()->school_id)]]);
        if (SickbayAdmission::query()->where('bed_id', $data['bed_id'])->where('status', 'admitted')->where('id', '!=', $admission->id)->exists()) {
            return back()->with('error', 'That bed is occupied.');
        }
        $admission->update($data);

        return back()->with('success', 'Moved to bed '.$admission->fresh('bed')->bed->label.'.');
    }

    public function discharge(Request $request, SickbayAdmission $admission): RedirectResponse
    {
        abort_unless($admission->isActive(), 422, 'Already discharged.');
        $data = $request->validate([
            'discharge_outcome' => ['required', Rule::in(array_keys(Lists::dischargeOutcomes()))],
            'discharge_summary' => ['required', 'string', 'max:3000'],
        ]);
        $admission->update($data + ['status' => 'discharged', 'discharged_at' => now(), 'discharged_by' => $request->user()->id]);

        if ($data['discharge_outcome'] === 'referred' && $request->user()->can('referrals.manage')) {
            return redirect()->route('referrals.create', ['visit' => $admission->visit_id, 'patient' => $admission->patient_id])->with('success', 'Discharged. Complete the referral.');
        }

        return redirect()->route('sickbay.index')->with('success', "{$admission->patient->first_name} discharged: ".Lists::dischargeOutcomes()[$data['discharge_outcome']].'.');
    }
}
