<?php

namespace App\Http\Controllers\Immunisation;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Immunisation;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Models\Vaccine;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ImmunisationController extends Controller
{
    public function index(Request $request): View
    {
        $vaccines = Vaccine::query()->where('is_active', true)->orderByDesc('is_routine')->orderBy('name')->get();
        $students = Patient::query()->active()->where('type', 'student')->count();

        // students who have all doses of each vaccine
        $doseCounts = Immunisation::query()->select('vaccine_id', 'patient_id', DB::raw('count(*) as doses'))->groupBy('vaccine_id', 'patient_id')->get()->groupBy('vaccine_id');
        $coverage = $vaccines->map(function (Vaccine $v) use ($doseCounts, $students) {
            $rows = $doseCounts->get($v->id, collect());
            $full = $rows->filter(fn ($r) => $r->doses >= $v->doses_required)->count();

            return ['vaccine' => $v, 'full' => $full, 'started' => $rows->count(), 'pct' => $students ? round($full / $students * 100) : 0];
        });

        $records = Immunisation::query()->with('patient.schoolClass', 'patient.arm', 'vaccine', 'giver')
            ->when($request->filled('vaccine'), fn ($q) => $q->where('vaccine_id', $request->query('vaccine')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('q'))))
            ->latest('given_on')->latest('id')->paginate(25)->withQueryString();

        return view('immunisations.index', ['records' => $records, 'coverage' => $coverage, 'vaccines' => $vaccines->pluck('name', 'id'), 'students' => $students]);
    }

    public function due(Request $request): View
    {
        $vaccines = Vaccine::query()->where('is_active', true)->orderByDesc('is_routine')->orderBy('name')->get();
        $vaccine = $vaccines->firstWhere('id', (int) $request->query('vaccine')) ?? $vaccines->first();
        $rows = collect();

        if ($vaccine) {
            $records = Immunisation::query()->where('vaccine_id', $vaccine->id)->get()->groupBy('patient_id');
            $patients = Patient::query()->active()->where('type', 'student')->with('schoolClass', 'arm', 'guardians')
                ->when($request->filled('class'), fn ($q) => $q->where('school_class_id', $request->query('class')))->orderBy('last_name')->get();

            foreach ($patients as $p) {
                $recs = $records->get($p->id, collect());
                if ($recs->count() >= $vaccine->doses_required) {
                    continue;
                }
                $last = $recs->sortByDesc('given_on')->first();
                $next = $last ? ($last->next_due_on ?? ($vaccine->interval_days ? $last->given_on->copy()->addDays($vaccine->interval_days) : null)) : null;
                $status = ! $last ? 'not_started' : ($next && $next->lt(today()) ? 'overdue' : ($next && $next->lte(today()->addDays(30)) ? 'due' : 'in_progress'));
                if ($status === 'in_progress' && ! $request->boolean('all')) {
                    continue;
                }
                $rows->push(['patient' => $p, 'doses' => $recs->count(), 'last' => $last?->given_on, 'next' => $next, 'status' => $status]);
            }
            $rows = $rows->sortBy(fn ($r) => ['overdue' => 0, 'due' => 1, 'not_started' => 2, 'in_progress' => 3][$r['status']].($r['next']?->format('Ymd') ?? '99999999'))->values();
        }

        return view('immunisations.due', [
            'vaccines' => $vaccines, 'vaccine' => $vaccine, 'rows' => $rows,
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'counts' => ['overdue' => $rows->where('status', 'overdue')->count(), 'due' => $rows->where('status', 'due')->count(), 'not_started' => $rows->where('status', 'not_started')->count()],
        ]);
    }

    public function create(Request $request): View
    {
        $patient = $request->filled('patient') ? Patient::query()->with('schoolClass', 'arm', 'immunisations')->find($request->query('patient')) : null;

        return view('immunisations.create', [
            'prefill' => $patient?->pickerPayload(),
            'vaccines' => Vaccine::query()->where('is_active', true)->orderBy('name')->get(),
            'campaign' => $request->query('campaign'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'vaccine_id' => ['required', Rule::exists('vaccines', 'id')->where('school_id', $request->user()->school_id)],
            'campaign_id' => ['nullable', 'exists:vaccination_campaigns,id'],
            'dose_number' => ['required', 'integer', 'between:1,10'],
            'given_on' => ['required', 'date', 'before_or_equal:today'],
            'batch_no' => ['nullable', 'string', 'max:60'],
            'site' => ['nullable', 'string', 'max:30'],
            'given_by_name' => ['nullable', 'string', 'max:150'],
            'source' => ['required', Rule::in(array_keys(Lists::immunisationSources()))],
            'next_due_on' => ['nullable', 'date', 'after:given_on'],
            'notes' => ['nullable', 'string', 'max:500'],
            'card' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $patient = Patient::query()->findOrFail($data['patient_id']);
        $vaccine = Vaccine::query()->findOrFail($data['vaccine_id']);

        if (Immunisation::query()->where('patient_id', $patient->id)->where('vaccine_id', $vaccine->id)->where('dose_number', $data['dose_number'])->exists()) {
            return back()->withInput()->withErrors(['dose_number' => "Dose {$data['dose_number']} of {$vaccine->name} is already recorded for {$patient->first_name}."]);
        }
        if (empty($data['next_due_on']) && $data['dose_number'] < $vaccine->doses_required && $vaccine->interval_days) {
            $data['next_due_on'] = \Carbon\Carbon::parse($data['given_on'])->addDays($vaccine->interval_days)->format('Y-m-d');
        }

        $imm = Immunisation::create(collect($data)->except('card')->all() + ['given_by' => $request->user()->id, 'given_by_name' => $data['given_by_name'] ?? $request->user()->name]);

        if ($request->hasFile('card')) {
            $file = $request->file('card');
            Attachment::create([
                'attachable_type' => $imm->getMorphClass(), 'attachable_id' => $imm->id, 'patient_id' => $patient->id, 'category' => 'immunisation_card',
                'title' => 'Immunisation card: '.$vaccine->name, 'path' => $file->store('attachments/'.$patient->id, 'local'), 'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'uploaded_by' => $request->user()->id,
            ]);
        }

        return redirect()->route('patients.show', ['patient' => $patient, 'tab' => 'immunisations'])->with('success', "{$vaccine->name} dose {$imm->dose_number} recorded for {$patient->first_name}.");
    }

    public function destroy(Immunisation $immunisation): RedirectResponse
    {
        $patient = $immunisation->patient;
        $immunisation->delete();

        return redirect()->route('patients.show', ['patient' => $patient, 'tab' => 'immunisations'])->with('success', 'Immunisation record removed (kept in the audit log).');
    }
}
