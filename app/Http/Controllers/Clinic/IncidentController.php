<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\Patient;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(Request $request): View
    {
        $incidents = Incident::query()->with('patient.schoolClass', 'patient.arm', 'reporter')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('severity'), fn ($q) => $q->where('severity', $request->query('severity')))
            ->when($request->filled('location'), fn ($q) => $q->where('location', 'like', '%'.$request->query('location').'%'))
            ->latest('occurred_at')->paginate(25)->withQueryString();

        return view('incidents.index', ['incidents' => $incidents]);
    }

    public function create(Request $request): View
    {
        $visit = $request->filled('visit') ? Visit::query()->with('patient.schoolClass', 'patient.arm')->find($request->query('visit')) : null;
        $patient = $visit?->patient ?? ($request->filled('patient') ? Patient::query()->with('schoolClass', 'arm')->find($request->query('patient')) : null);

        return view('incidents.create', [
            'visit' => $visit,
            'prefill' => $patient ? app(VisitController::class)->pickerPayload($patient) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['nullable', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'visit_id' => ['nullable', 'exists:visits,id'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
            'type' => ['required', Rule::in(array_keys(Lists::incidentTypes()))],
            'location' => ['required', 'string', 'max:150'],
            'activity' => ['nullable', 'string', 'max:150'],
            'severity' => ['required', Rule::in(array_keys(Lists::severities()))],
            'description' => ['required', 'string', 'max:3000'],
            'witnesses' => ['nullable', 'string', 'max:1000'],
            'action_taken' => ['nullable', 'string', 'max:2000'],
        ]);

        $incident = Incident::create($data + ['incident_no' => Sequence::next('incident_no', 'INC', 5, true), 'reported_by' => $request->user()->id]);

        return redirect()->route('incidents.show', $incident)->with('success', 'Incident report saved.');
    }

    public function show(Incident $incident): View
    {
        $incident->load('patient.schoolClass', 'patient.arm', 'reporter', 'visit');
        Audit::view($incident, "Opened incident {$incident->incident_no}", $incident->patient_id);

        return view('incidents.show', ['incident' => $incident, 'patient' => $incident->patient]);
    }

    public function print(Incident $incident): View
    {
        $incident->load('patient.schoolClass', 'patient.arm', 'reporter');
        Audit::print($incident, "incident report {$incident->incident_no}", $incident->patient_id);

        return view('incidents.print', ['incident' => $incident, 'back' => route('incidents.show', $incident)]);
    }
}
