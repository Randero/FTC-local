<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Diagnosis;
use App\Models\Item;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Models\Visit;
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

class VisitController extends Controller
{
    // ------------------------------------------------------------------- queue
    public function queue(Request $request): View
    {
        return view('visits.queue', $this->queueData($request));
    }

    /** Just the queue panel, polled by the page every 20 seconds. */
    public function queueFragment(Request $request): View
    {
        return view('visits._queue', $this->queueData($request));
    }

    protected function queueData(Request $request): array
    {
        $user = $request->user();
        $visits = Visit::query()->open()->with('patient.schoolClass', 'patient.arm', 'attendedBy')->queueOrder()->get();

        $term = Term::current();
        $threshold = (int) Settings::get('frequent_visit_threshold', 5);
        $counts = $term ? Visit::query()->whereIn('patient_id', $visits->pluck('patient_id'))
            ->whereDate('arrived_at', '>=', $term->starts_on)->whereDate('arrived_at', '<=', $term->ends_on)
            ->select('patient_id', DB::raw('count(*) as c'))->groupBy('patient_id')->pluck('c', 'patient_id') : collect();

        $today = Visit::query()->onDate(today())->get(['status', 'outcome']);

        return [
            'visits' => $visits,
            'frequent' => $counts->filter(fn ($c) => $c >= $threshold)->keys()->all(),
            'counts' => $counts,
            'stats' => [
                'waiting' => $visits->where('status', 'waiting')->count(),
                'triage' => $visits->where('status', 'in_triage')->count(),
                'clinician' => $visits->where('status', 'with_clinician')->count(),
                'done' => $today->where('status', 'completed')->count(),
            ],
            'user' => $user,
        ];
    }

    // ---------------------------------------------------------------- register
    public function index(Request $request): View
    {
        $from = $request->query('from', $request->query('date', today()->toDateString()));
        $to = $request->query('to', $request->query('date', today()->toDateString()));
        $user = $request->user();

        $query = Visit::query()->with('patient.schoolClass', 'patient.arm', 'attendedBy', 'visitDiagnoses.diagnosis')
            ->whereDate('arrived_at', '>=', $from)->whereDate('arrived_at', '<=', $to)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->query('priority')))
            ->when($request->filled('outcome'), fn ($q) => $q->where('outcome', $request->query('outcome')))
            ->when($request->filled('class'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->where('school_class_id', $request->query('class'))))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('patient', fn ($p) => $p->search($request->query('q')))->orWhere('complaint', 'like', '%'.$request->query('q').'%')))
            ->orderByDesc('arrived_at');

        $summary = (clone $query)->reorder()->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status');

        return view('visits.index', [
            'visits' => $query->paginate(30)->withQueryString(),
            'from' => $from, 'to' => $to, 'summary' => $summary,
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'user' => $user,
        ]);
    }

    // ----------------------------------------------------------------- sign-in
    public function create(Request $request): View
    {
        $patient = $request->filled('patient') ? Patient::query()->with('schoolClass', 'arm')->find($request->query('patient')) : null;

        return view('visits.create', [
            'prefill' => $patient ? $this->pickerPayload($patient) : null,
            'complaints' => Complaint::query()->where('is_active', true)->orderBy('name')->pluck('name'),
            'restricted' => collect(config('clinic.restricted_categories'))->filter(fn ($l, $k) => $request->user()->canViewRestricted($k)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'complaint' => ['required', 'string', 'max:255'],
            'complaint_details' => ['nullable', 'string', 'max:2000'],
            'sent_by' => ['required', Rule::in(array_keys(Lists::sentBy()))],
            'sent_by_name' => ['nullable', 'string', 'max:150'],
            'priority' => ['required', Rule::in(array_keys(Lists::priorities()))],
            'arrived_at' => ['nullable', 'date', 'before_or_equal:now'],
            'restricted_category' => ['nullable', Rule::in(array_keys(config('clinic.restricted_categories')))],
        ]);

        $patient = Patient::query()->findOrFail($data['patient_id']);
        if ($patient->status !== 'active') {
            return back()->withInput()->withErrors(['patient_id' => 'This patient is archived. Restore the record first.']);
        }
        if (! empty($data['restricted_category']) && ! $request->user()->canViewRestricted($data['restricted_category'])) {
            abort(403, 'You are not named for this restricted category.');
        }

        // one open visit at a time
        if ($existing = Visit::query()->where('patient_id', $patient->id)->open()->first()) {
            return redirect()->route('visits.show', $existing)->with('warning', "{$patient->full_name} is already signed in. Opened the current visit.");
        }

        $arrived = ! empty($data['arrived_at']) ? \Carbon\Carbon::parse($data['arrived_at']) : now();
        $term = Term::containing($arrived);

        $visit = Visit::create([
            'visit_no' => Sequence::next('visit_no', 'V', 6),
            'patient_id' => $patient->id,
            'academic_session_id' => $term?->academic_session_id,
            'term_id' => $term?->id,
            'arrived_at' => $arrived,
            'sent_by' => $data['sent_by'],
            'sent_by_name' => $data['sent_by_name'] ?? null,
            'priority' => $data['priority'],
            'status' => 'waiting',
            'complaint' => $data['complaint'],
            'complaint_details' => $data['complaint_details'] ?? null,
            'restricted_category' => $data['restricted_category'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $msg = "{$patient->first_name} was signed in".($visit->priority === 'emergency' ? ' as an EMERGENCY and moved to the top of the queue' : '').'.';
        $count = Visit::query()->where('patient_id', $patient->id)->where('term_id', $term?->id)->count();
        if ($term && $count >= (int) Settings::get('frequent_visit_threshold', 5)) {
            $msg .= " Frequent visitor: visit $count this term.";
        }

        // emergencies go straight to the workspace; others back to the queue (or sign in the next student)
        $to = $visit->priority === 'emergency' && $request->user()->can('visits.view') ? route('visits.show', $visit) : ($request->user()->can('visits.view') ? route('visits.queue') : route('visits.create'));

        return redirect($to)->with($visit->priority === 'emergency' ? 'warning' : 'success', $msg);
    }

    // ----------------------------------------------------------------- workspace
    public function show(Request $request, Visit $visit): View
    {
        $user = $request->user();
        $this->guardRestricted($visit);
        $visit->load([
            'patient.schoolClass', 'patient.arm', 'patient.house', 'patient.hostel', 'patient.allergies', 'patient.conditions', 'patient.guardians', 'patient.medications',
            'vitals.recorder', 'notes.author', 'notes.reviewer', 'visitDiagnoses.diagnosis', 'rapidTests.performer', 'treatments.giver', 'labRequests.requester',
            'prescriptions.items.item', 'prescriptions.prescriber', 'excuseSlips', 'parentContacts.contactedBy', 'parentContacts.guardian',
            'admission.bed.ward', 'referral.hospital', 'attendedBy', 'creator',
        ]);
        $patient = $visit->patient;
        Audit::view($visit, "Opened visit {$visit->visit_no} of {$patient->full_name}", $patient->id);

        $canMedical = $user->can('patients.medical');
        $previous = Visit::query()->where('patient_id', $patient->id)->where('id', '!=', $visit->id)->with('visitDiagnoses.diagnosis')->latest('arrived_at')->limit(5)->get();

        return view('visits.show', [
            'visit' => $visit,
            'patient' => $patient,
            'previous' => $previous,
            'diagnoses' => Diagnosis::query()->where('is_active', true)->orderByDesc('is_common')->orderBy('name')->limit(2000)->get(['id', 'code', 'name', 'is_common']),
            'ranges' => $this->rangesFor($patient),
            'canMedical' => $canMedical,
            'isDoctor' => $user->role?->slug === 'doctor',
            'termVisits' => $visit->term_id ? Visit::query()->where('patient_id', $patient->id)->where('term_id', $visit->term_id)->count() : 0,
            'threshold' => (int) Settings::get('frequent_visit_threshold', 5),
            'drugItems' => $user->can('prescriptions.create') ? Item::query()->active()->where('type', 'drug')->count() : 0,
        ]);
    }

    public function call(Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        if ($visit->status === 'waiting') {
            $visit->update(['status' => 'in_triage', 'called_at' => now(), 'attended_by' => auth()->id()]);
        }

        return redirect()->route('visits.show', $visit);
    }

    public function priority(Request $request, Visit $visit): RedirectResponse
    {
        $data = $request->validate(['priority' => ['required', Rule::in(array_keys(Lists::priorities()))]]);
        $visit->update($data);

        return back()->with('success', 'Priority changed to '.strtolower(Lists::priorities()[$data['priority']]).'.');
    }

    public function cancel(Request $request, Visit $visit): RedirectResponse
    {
        abort_unless($visit->isOpen(), 422, 'Only open visits can be cancelled.');
        $visit->update(['status' => 'cancelled', 'outcome_notes' => $request->input('reason', 'Cancelled at sign-in'), 'completed_at' => now()]);

        return redirect()->route('visits.queue')->with('success', 'Visit cancelled.');
    }

    // --------------------------------------------------------------- follow-ups
    public function followUps(Request $request): View
    {
        $filter = $request->query('show', 'open');
        $visits = Visit::query()->with('patient.schoolClass', 'patient.arm', 'patient.guardians')->whereNotNull('follow_up_date')
            ->when($filter === 'open', fn ($q) => $q->whereNull('follow_up_done_at'))
            ->when($filter === 'overdue', fn ($q) => $q->whereNull('follow_up_done_at')->whereDate('follow_up_date', '<', today()))
            ->when($filter === 'done', fn ($q) => $q->whereNotNull('follow_up_done_at'))
            ->orderBy('follow_up_date')->paginate(30)->withQueryString();

        return view('visits.followups', ['visits' => $visits, 'filter' => $filter]);
    }

    public function followUpDone(Visit $visit): RedirectResponse
    {
        $visit->update(['follow_up_done_at' => now()]);

        return back()->with('success', 'Follow-up marked as done.');
    }

    // ------------------------------------------------------------------ helpers
    public function pickerPayload(Patient $p): array
    {
        return $p->pickerPayload();
    }

    /** min/max for each vital for this patient's age, used for live warnings in the triage form. */
    protected function rangesFor(Patient $patient): array
    {
        return VitalsService::forAge($patient->age);
    }
}
