<?php

namespace App\Http\Controllers\Emergency;

use App\Http\Controllers\Controller;
use App\Models\Emergency;
use App\Models\EmergencyProtocol;
use App\Models\Patient;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmergencyController extends Controller
{
    public function index(Request $request): View
    {
        $emergencies = Emergency::query()->with('patient.schoolClass', 'patient.arm', 'recorder')
            ->when($request->filled('type'), fn ($q) => $q->where('event_type', $request->query('type')))
            ->latest('occurred_at')->paginate(25)->withQueryString();

        return view('emergency.index', ['emergencies' => $emergencies]);
    }

    public function create(Request $request): View
    {
        $patient = $request->filled('patient') ? Patient::query()->with('schoolClass', 'arm', 'allergies', 'conditions', 'guardians')->find($request->query('patient')) : null;

        return view('emergency.create', [
            'patient' => $patient, 'prefill' => $patient?->pickerPayload(), 'visit' => $request->query('visit'),
            'protocols' => EmergencyProtocol::query()->orderBy('sort_order')->get(['id', 'title', 'slug']),
        ]);
    }

    /** Everything staff need in the first seconds: allergies, conditions, medicines and who to call. */
    public function patientCard(Patient $patient): JsonResponse
    {
        $patient->load('allergies', 'conditions', 'medications', 'guardians');
        Audit::view($patient, "Opened emergency card for {$patient->full_name}");

        return response()->json([
            'name' => $patient->full_name, 'class' => $patient->class_label, 'age' => $patient->age_label, 'gender' => ucfirst((string) $patient->gender),
            'blood_group' => $patient->blood_group, 'genotype' => $patient->genotype, 'weight' => $patient->weight_kg,
            'allergies' => $patient->allergies->map(fn ($a) => ['name' => $a->allergen, 'severity' => $a->severity, 'reaction' => $a->reaction])->values(),
            'conditions' => $patient->conditions->where('is_active', true)->map(fn ($c) => ['name' => $c->name, 'serious' => (bool) $c->is_serious])->values(),
            'medications' => $patient->medications->where('is_active', true)->pluck('drug_name')->values(),
            'contacts' => $patient->guardians->map(fn ($g) => ['name' => $g->name, 'relationship' => $g->relationship, 'phone' => $g->phone, 'tel' => $g->dialNumber(), 'preferred' => (bool) $g->is_preferred])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['nullable', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'visit_id' => ['nullable', 'exists:visits,id'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'event_type' => ['required', Rule::in(array_keys(Lists::emergencyTypes()))],
            'event' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:150'],
            'actions_taken' => ['nullable', 'string', 'max:3000'],
            'staff_present' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:2000'],
        ]);
        $emergency = Emergency::create($data + ['emergency_no' => Sequence::next('emergency_no', 'EMG', 5, true), 'recorded_by' => $request->user()->id]);

        return redirect()->route('emergencies.show', $emergency)->with('success', 'Emergency recorded.');
    }

    public function show(Emergency $emergency): View
    {
        $emergency->load('patient.schoolClass', 'patient.arm', 'patient.allergies', 'patient.conditions', 'patient.guardians', 'recorder', 'visit');
        Audit::view($emergency, "Opened emergency {$emergency->emergency_no}", $emergency->patient_id);

        return view('emergency.show', ['emergency' => $emergency, 'patient' => $emergency->patient]);
    }

    public function update(Request $request, Emergency $emergency): RedirectResponse
    {
        $emergency->update($request->validate([
            'actions_taken' => ['nullable', 'string', 'max:3000'],
            'staff_present' => ['nullable', 'string', 'max:1000'],
            'outcome' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('success', 'Emergency record updated.');
    }
}
