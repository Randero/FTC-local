<?php

namespace App\Http\Controllers\Patients;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Arm;
use App\Models\Dispensing;
use App\Models\Hostel;
use App\Models\House;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');

        $query = Patient::query()->with('schoolClass', 'arm', 'house', 'hostel')
            ->when($request->filled('q'), fn ($q) => $q->search($request->query('q')))
            ->when($request->filled('class'), fn ($q) => $q->where('school_class_id', $request->query('class')))
            ->when($request->filled('arm'), fn ($q) => $q->where('arm_id', $request->query('arm')))
            ->when($request->filled('house'), fn ($q) => $q->where('house_id', $request->query('house')))
            ->when($request->filled('hostel'), fn ($q) => $q->where('hostel_id', $request->query('hostel')))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->query('gender')))
            ->when($request->filled('residence'), fn ($q) => $q->where('residence', $request->query('residence')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($status === 'archived', fn ($q) => $q->where('status', '!=', 'active'))
            ->when($status === 'active', fn ($q) => $q->where('status', 'active'))
            ->when($request->boolean('alert'), fn ($q) => $q->where('has_alert', true))
            ->orderBy('last_name')->orderBy('first_name');

        return view('patients.index', [
            'patients' => $query->paginate(25)->withQueryString(),
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'arms' => Arm::query()->orderBy('name')->pluck('name', 'id'),
            'houses' => House::query()->orderBy('name')->pluck('name', 'id'),
            'hostels' => Hostel::query()->orderBy('name')->pluck('name', 'id'),
            'totals' => [
                'active' => Patient::query()->where('status', 'active')->count(),
                'archived' => Patient::query()->where('status', '!=', 'active')->count(),
                'alerts' => Patient::query()->where('status', 'active')->where('has_alert', true)->count(),
            ],
            'canMedical' => $request->user()->can('patients.medical'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('patients.form', $this->formData(new Patient(['type' => $request->query('type', 'student'), 'residence' => 'day'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $guardian = $request->validate([
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relationship' => ['nullable', 'string', 'max:40'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'guardian_email' => ['nullable', 'email', 'max:150'],
        ]);

        $patient = DB::transaction(function () use ($data, $guardian, $request) {
            $patient = Patient::create($data + ['status' => 'active']);
            if ($request->hasFile('photo')) {
                $patient->update(['photo_path' => $request->file('photo')->store('patients/photos', 'public')]);
            }
            if (! empty($guardian['guardian_name'])) {
                $patient->guardians()->create([
                    'name' => $guardian['guardian_name'], 'relationship' => $guardian['guardian_relationship'] ?? null,
                    'phone' => $guardian['guardian_phone'] ?? null, 'email' => $guardian['guardian_email'] ?? null, 'is_preferred' => true,
                ]);
            }

            return $patient;
        });

        return redirect()->route('patients.show', $patient)->with('success', "{$patient->full_name} was registered with clinic number {$patient->clinic_no}.");
    }

    public function show(Request $request, Patient $patient): View
    {
        $user = $request->user();
        $medical = $user->can('patients.medical');
        $patient->load('schoolClass', 'arm', 'house', 'hostel', 'admissionSession', 'guardians');
        Audit::view($patient, "Opened record of {$patient->full_name}");

        $data = ['patient' => $patient, 'medical' => $medical, 'tab' => $request->query('tab', 'overview')];

        if ($medical) {
            $patient->load(['allergies.recorder', 'conditions', 'medications', 'consents', 'immunisations.vaccine']);
            $term = Term::current();
            $termVisits = $term ? Visit::query()->where('patient_id', $patient->id)->whereDate('arrived_at', '>=', $term->starts_on)->whereDate('arrived_at', '<=', $term->ends_on)->count() : 0;
            $threshold = (int) Settings::get('frequent_visit_threshold', 5);
            $vitals = $patient->vitals()->latest('recorded_at')->limit(12)->get()->reverse()->values();

            $data += [
                'timeline' => $this->timeline($patient, $user),
                'termVisits' => $termVisits,
                'frequent' => $termVisits >= $threshold,
                'threshold' => $threshold,
                'attachments' => $patient->attachments()->with('uploader')->get(),
                'lastVisit' => Visit::query()->where('patient_id', $patient->id)->latest('arrived_at')->first(),
                'openVisit' => Visit::query()->where('patient_id', $patient->id)->open()->first(),
                'trend' => $this->trendSpec($vitals),
                'vitalRows' => $vitals->reverse()->values(),
                'consentTypes' => Lists::consentTypes(),
                'labRequests' => $user->can('lab.view') ? $patient->labRequests()->latest('requested_at')->limit(40)->get() : collect(),
            ];
        }

        return view('patients.show', $data);
    }

    public function edit(Patient $patient): View
    {
        return view('patients.form', $this->formData($patient));
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        $patient->update($this->validated($request, $patient));
        if ($request->hasFile('photo')) {
            $this->replacePhoto($patient, $request);
        }

        return redirect()->route('patients.show', $patient)->with('success', 'Details updated.');
    }

    public function photo(Request $request, Patient $patient): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'max:4096']]);
        $this->replacePhoto($patient, $request);

        return back()->with('success', 'Photo updated.');
    }

    public function archive(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['graduated', 'withdrawn', 'transferred'])],
            'archive_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $patient->update($data + ['archived_at' => now()]);

        return redirect()->route('patients.index', ['status' => 'archived'])->with('success', "{$patient->full_name} was archived. The record is kept.");
    }

    public function restore(Patient $patient): RedirectResponse
    {
        $patient->update(['status' => 'active', 'archived_at' => null, 'archive_reason' => null]);

        return redirect()->route('patients.show', $patient)->with('success', 'Patient restored to the active register.');
    }

    /** Printable health summary card. */
    public function card(Patient $patient): View
    {
        $patient->load('schoolClass', 'arm', 'house', 'hostel', 'allergies', 'conditions', 'medications', 'guardians', 'consents', 'immunisations.vaccine');
        Audit::print($patient, "health summary card of {$patient->full_name}");

        return view('patients.card', ['patient' => $patient, 'back' => route('patients.show', $patient)]);
    }

    /** Complete health history for a parent, a transfer or graduation. */
    public function report(Request $request, Patient $patient): View
    {
        $patient->load('schoolClass', 'arm', 'house', 'hostel', 'allergies', 'conditions', 'medications', 'guardians', 'immunisations.vaccine');
        $user = $request->user();

        $visits = Visit::query()->where('patient_id', $patient->id)->with(['visitDiagnoses.diagnosis', 'attendedBy', 'prescriptions.items.item', 'treatments'])
            ->orderBy('arrived_at')->get()->reject(fn ($v) => $v->hiddenFrom($user))->values();

        Audit::print($patient, "complete health report of {$patient->full_name}");

        return view('patients.report', [
            'patient' => $patient, 'visits' => $visits,
            'admissions' => $patient->admissions()->get(), 'referrals' => $patient->referrals()->with('hospital')->get(),
            'back' => route('patients.show', $patient),
        ]);
    }

    // -------------------------------------------------------------------- helpers
    protected function formData(Patient $patient): array
    {
        return [
            'patient' => $patient,
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id')->all(),
            'arms' => Arm::query()->orderBy('name')->pluck('name', 'id')->all(),
            'houses' => House::query()->orderBy('name')->pluck('name', 'id')->all(),
            'hostels' => Hostel::query()->orderBy('name')->pluck('name', 'id')->all(),
            'sessions' => AcademicSession::query()->orderByDesc('name')->pluck('name', 'id')->all(),
            'bloodGroups' => array_combine(config('clinic.blood_groups'), config('clinic.blood_groups')),
            'genotypes' => array_combine(config('clinic.genotypes'), config('clinic.genotypes')),
        ];
    }

    protected function validated(Request $request, ?Patient $patient = null): array
    {
        $unique = fn (string $col) => Rule::unique('patients', $col)->where('school_id', auth()->user()->school_id)->ignore($patient?->id);

        $data = $request->validate([
            'type' => ['required', Rule::in(['student', 'staff'])],
            'admission_no' => ['nullable', 'string', 'max:40', $unique('admission_no')],
            'staff_no' => ['nullable', 'string', 'max:40', $unique('staff_no')],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'other_names' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
            'arm_id' => ['nullable', 'exists:arms,id'],
            'house_id' => ['nullable', 'exists:houses,id'],
            'hostel_id' => ['nullable', 'exists:hostels,id'],
            'residence' => ['required', Rule::in(['boarding', 'day'])],
            'admission_session_id' => ['nullable', 'exists:academic_sessions,id'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'blood_group' => ['nullable', Rule::in(config('clinic.blood_groups'))],
            'genotype' => ['nullable', Rule::in(config('clinic.genotypes'))],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:3,300'],
            'disabilities' => ['nullable', 'string', 'max:1000'],
            'special_needs' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($data['photo']); // handled separately, stored on the public disk

        return $data;
    }

    protected function replacePhoto(Patient $patient, Request $request): void
    {
        if ($patient->photo_path) {
            Storage::disk('public')->delete($patient->photo_path);
        }
        $patient->update(['photo_path' => $request->file('photo')->store('patients/photos', 'public')]);
    }

    /** Everything that happened to this student, newest first. */
    protected function timeline(Patient $patient, $user)
    {
        $events = collect();

        Visit::query()->where('patient_id', $patient->id)->with('visitDiagnoses.diagnosis')->get()->each(function (Visit $v) use ($events, $user) {
            $hidden = $v->hiddenFrom($user);
            $events->push([
                'at' => $v->arrived_at, 'type' => 'visit', 'icon' => 'stethoscope', 'tone' => 'blue',
                'title' => $hidden ? 'Restricted visit' : ($v->primary_diagnosis ?? $v->complaint),
                'detail' => $hidden ? 'Visible only to named staff' : trim($v->complaint.($v->outcome_label ? ' · '.$v->outcome_label : '')),
                'url' => $hidden ? null : route('visits.show', $v),
            ]);
        });

        Dispensing::query()->where('patient_id', $patient->id)->with('item')->get()->each(fn ($d) => $events->push([
            'at' => $d->dispensed_at, 'type' => 'drug', 'icon' => 'pill', 'tone' => 'teal',
            'title' => 'Dispensed: '.$d->item->display_name, 'detail' => rtrim(rtrim(number_format($d->quantity, 2), '0'), '.').' '.$d->item->unit, 'url' => null,
        ]));

        $patient->admissions()->get()->each(fn ($a) => $events->push([
            'at' => $a->admitted_at, 'type' => 'admission', 'icon' => 'bed-double', 'tone' => 'violet',
            'title' => 'Admitted to sick bay', 'detail' => $a->reason.($a->discharged_at ? ' · stayed '.$a->lengthLabel() : ' · still admitted'),
            'url' => $user->can('sickbay.manage') ? route('sickbay.show', $a) : null,
        ]));

        $patient->referrals()->with('hospital')->get()->each(fn ($r) => $events->push([
            'at' => $r->referred_at, 'type' => 'referral', 'icon' => 'ambulance', 'tone' => 'rose',
            'title' => 'Referred to '.$r->hospital->name, 'detail' => $r->reason, 'url' => $user->can('referrals.view') ? route('referrals.show', $r) : null,
        ]));

        $patient->immunisations->each(fn ($i) => $events->push([
            'at' => $i->given_on->startOfDay(), 'type' => 'immunisation', 'icon' => 'syringe', 'tone' => 'green',
            'title' => 'Vaccinated: '.$i->vaccine->name, 'detail' => 'Dose '.$i->dose_number, 'url' => null,
        ]));

        return $events->sortByDesc('at')->values();
    }

    /** Spec for the vital-sign trend chart (temperature on the left axis, pulse on the right). */
    protected function trendSpec($vitals): array
    {
        return [
            'labels' => $vitals->map(fn ($v) => $v->recorded_at->format('d M'))->all(),
            'leftTitle' => 'Temp °C / SpO₂ % / Pain',
            'rightTitle' => 'Pulse / BP / Resp.',
            'datasets' => [
                ['label' => 'Temperature °C', 'data' => $vitals->pluck('temperature_c')->all(), 'color' => 'rose'],
                ['label' => 'Pulse', 'data' => $vitals->pluck('pulse')->all(), 'color' => 'blue', 'axis' => 'y2'],
                ['label' => 'Systolic BP', 'data' => $vitals->pluck('systolic')->all(), 'color' => 'violet', 'axis' => 'y2'],
                ['label' => 'SpO₂ %', 'data' => $vitals->pluck('spo2')->all(), 'color' => 'teal'],
            ],
        ];
    }
}
