<?php

namespace App\Http\Controllers\Referral;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Dispensing;
use App\Models\Hospital;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\User;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferralController extends Controller
{
    public function index(Request $request): View
    {
        $referrals = Referral::query()->with('patient.schoolClass', 'patient.arm', 'hospital', 'referrer')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('hospital'), fn ($q) => $q->where('hospital_id', $request->query('hospital')))
            ->when($request->filled('urgency'), fn ($q) => $q->where('urgency', $request->query('urgency')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('q'))))
            ->latest('referred_at')->paginate(25)->withQueryString();

        return view('referrals.index', [
            'referrals' => $referrals,
            'hospitals' => Hospital::query()->orderBy('name')->pluck('name', 'id')->all(),
            'open' => Referral::query()->whereIn('status', ['pending', 'attended', 'admitted'])->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $visit = $request->filled('visit') ? Visit::query()->with('patient.schoolClass', 'patient.arm', 'visitDiagnoses.diagnosis', 'treatments', 'notes', 'vitals')->find($request->query('visit')) : null;
        $patient = $visit?->patient ?? ($request->filled('patient') ? Patient::query()->with('schoolClass', 'arm')->find($request->query('patient')) : null);
        if ($visit) {
            $this->guardRestricted($visit);
        }

        $findings = '';
        $given = '';
        if ($visit) {
            $note = $visit->currentNotes()->last();
            $v = $visit->vitals->last();
            $findings = trim(collect([
                $v ? 'Vitals: temp '.($v->temperature_c ?? '–').' °C, BP '.($v->bloodPressure() ?? '–').', pulse '.($v->pulse ?? '–').', SpO₂ '.($v->spo2 ?? '–').'%.' : null,
                $note?->examination, $note?->assessment,
            ])->filter()->implode("\n"));
            $drugs = Dispensing::query()->with('item')->where('visit_id', $visit->id)->get()->map(fn ($d) => $d->item->display_name)->unique()->implode(', ');
            $given = trim(collect([$visit->treatments->pluck('description')->implode('; '), $drugs ? 'Drugs given: '.$drugs : null])->filter()->implode("\n"));
        }

        return view('referrals.create', [
            'visit' => $visit, 'patient' => $patient, 'prefill' => $patient?->pickerPayload(),
            'hospitals' => Hospital::query()->where('is_active', true)->orderBy('distance_km')->get(),
            'staff' => User::query()->where('school_id', $request->user()->school_id)->where('status', 'active')->orderBy('name')->pluck('name', 'id')->all(),
            'reason' => $visit ? trim($visit->primary_diagnosis ? $visit->primary_diagnosis.' ('.$visit->complaint.')' : $visit->complaint) : '',
            'findings' => $findings, 'given' => $given,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'visit_id' => ['nullable', 'exists:visits,id'],
            'hospital_id' => ['required', Rule::exists('hospitals', 'id')->where('school_id', $request->user()->school_id)],
            'urgency' => ['required', Rule::in(['routine', 'urgent', 'emergency'])],
            'reason' => ['required', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:3000'],
            'treatment_given' => ['nullable', 'string', 'max:3000'],
            'transport' => ['nullable', Rule::in(array_keys(Lists::transports()))],
            'escort_user_id' => ['nullable', 'exists:users,id'],
            'escort_name' => ['nullable', 'string', 'max:150'],
            'departed_at' => ['nullable', 'date'],
            'parent_notified' => ['boolean'],
            'parent_notified_how' => ['nullable', 'string', 'max:150'],
        ]);

        $referral = Referral::create($data + [
            'referral_no' => Sequence::next('referral_no', 'REF', 5, true),
            'referred_by' => $request->user()->id, 'referred_at' => now(), 'status' => 'pending',
            'parent_notified' => $request->boolean('parent_notified'),
            'parent_notified_at' => $request->boolean('parent_notified') ? now() : null,
            'parent_notified_by' => $request->boolean('parent_notified') ? $request->user()->id : null,
        ]);

        if (! empty($data['visit_id'])) {
            $visit = Visit::query()->find($data['visit_id']);
            if ($visit && $visit->isOpen()) {
                $visit->update(['outcome' => 'referred', 'status' => 'completed', 'completed_at' => now(), 'attended_by' => $visit->attended_by ?? $request->user()->id]);
            }
        }

        return redirect()->route('referrals.show', $referral)->with('success', 'Referral created. Print the letter for the escort to carry.');
    }

    public function show(Referral $referral): View
    {
        $referral->load('patient.schoolClass', 'patient.arm', 'patient.guardians', 'patient.allergies', 'hospital', 'referrer', 'escort', 'visit', 'parentNotifier');
        $patient = $referral->patient;
        Audit::view($referral, "Opened referral {$referral->referral_no}", $patient->id);

        return view('referrals.show', [
            'referral' => $referral, 'patient' => $patient,
            'reports' => Attachment::query()->where('attachable_type', $referral->getMorphClass())->where('attachable_id', $referral->id)->with('uploader')->latest()->get(),
            'canResult' => $this->can('referrals.manage'),
        ]);
    }

    public function update(Request $request, Referral $referral): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lists::referralStatuses()))],
            'hospital_diagnosis' => ['nullable', 'string', 'max:2000'],
            'hospital_treatment' => ['nullable', 'string', 'max:2000'],
            'admitted_on' => ['nullable', 'date'],
            'discharged_on' => ['nullable', 'date', 'after_or_equal:admitted_on'],
            'returned_on' => ['nullable', 'date'],
            'follow_up_instructions' => ['nullable', 'string', 'max:2000'],
            'parent_notified' => ['boolean'],
            'parent_notified_how' => ['nullable', 'string', 'max:150'],
            'report' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $update = collect($data)->except('report')->all() + ['result_recorded_by' => $request->user()->id];
        if ($request->boolean('parent_notified') && ! $referral->parent_notified) {
            $update += ['parent_notified_at' => now(), 'parent_notified_by' => $request->user()->id];
        }
        $referral->update($update);

        if ($request->hasFile('report')) {
            $file = $request->file('report');
            Attachment::create([
                'attachable_type' => $referral->getMorphClass(), 'attachable_id' => $referral->id, 'patient_id' => $referral->patient_id,
                'category' => 'referral_report', 'title' => 'Hospital report for '.$referral->referral_no, 'path' => $file->store('attachments/'.$referral->patient_id, 'local'),
                'original_name' => $file->getClientOriginalName(), 'mime' => $file->getMimeType(), 'size_bytes' => $file->getSize(), 'uploaded_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', 'Hospital result recorded.');
    }

    public function letter(Referral $referral): View
    {
        $referral->load('patient.schoolClass', 'patient.arm', 'patient.allergies', 'patient.conditions', 'patient.guardians', 'hospital', 'referrer.role', 'escort');
        Audit::print($referral, "referral letter {$referral->referral_no}", $referral->patient_id);

        return view('referrals.letter', ['r' => $referral, 'back' => route('referrals.show', $referral)]);
    }
}
