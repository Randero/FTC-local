<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\ClinicalNote;
use App\Models\Diagnosis;
use App\Models\RapidTest;
use App\Models\Treatment;
use App\Models\Visit;
use App\Models\VisitDiagnosis;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Notes (SOAP), diagnoses, rapid tests, treatment given, and visit outcome. */
class ConsultationController extends Controller
{
    protected function open(Visit $visit): void
    {
        $this->guardRestricted($visit);
        if ($visit->status === 'waiting') {
            $visit->update(['status' => 'with_clinician', 'called_at' => now()]);
        }
        if (! $visit->attended_by) {
            $visit->update(['attended_by' => auth()->id()]);
        }
    }

    protected function back(Visit $visit, string $anchor, string $msg): RedirectResponse
    {
        return redirect()->route('visits.show', $visit)->withFragment($anchor)->with('success', $msg);
    }

    // ------------------------------------------------------------------- notes
    protected function noteRules(): array
    {
        return collect(['history', 'examination', 'subjective', 'objective', 'assessment', 'plan'])->mapWithKeys(fn ($f) => [$f => ['nullable', 'string', 'max:5000']])->all();
    }

    public function storeNote(Request $request, Visit $visit): RedirectResponse
    {
        $this->open($visit);
        $data = $request->validate($this->noteRules());
        if (! array_filter($data)) {
            return back()->withErrors(['subjective' => 'Write something in at least one box.'])->withInput();
        }

        ClinicalNote::create($data + [
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'kind' => $request->user()->role?->slug === 'doctor' ? 'doctor' : 'nurse',
            'author_id' => $request->user()->id,
        ]);

        return $this->back($visit, 'consultation', 'Consultation note saved.');
    }

    /** A correction is a new note pointing at the original. The original stays, marked as superseded. */
    public function amendNote(Request $request, ClinicalNote $note): RedirectResponse
    {
        $visit = $note->visit;
        $this->guardRestricted($visit);
        abort_if($note->isSuperseded(), 422, 'This note was already amended. Amend the latest version.');

        $data = $request->validate($this->noteRules() + ['amendment_reason' => ['required', 'string', 'max:255']]);
        $reason = $data['amendment_reason'];
        unset($data['amendment_reason']);

        ClinicalNote::create($data + [
            'visit_id' => $note->visit_id,
            'patient_id' => $note->patient_id,
            'kind' => $request->user()->role?->slug === 'doctor' ? 'doctor' : 'nurse',
            'author_id' => $request->user()->id,
            'amends_note_id' => $note->id,
            'amendment_reason' => $reason,
        ]);
        $note->update(['superseded_at' => now()]);

        return $this->back($visit, 'consultation', 'Amendment saved. The original note is kept in the history.');
    }

    public function reviewNote(Request $request, ClinicalNote $note): RedirectResponse
    {
        $this->guardRestricted($note->visit);
        $data = $request->validate(['review_comment' => ['nullable', 'string', 'max:255']]);
        $note->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return $this->back($note->visit, 'consultation', 'Note reviewed and countersigned.');
    }

    // --------------------------------------------------------------- diagnoses
    public function storeDiagnosis(Request $request, Visit $visit): RedirectResponse
    {
        $this->open($visit);
        $data = $request->validate([
            'diagnosis_id' => ['required', Rule::exists('diagnoses', 'id')->where('school_id', $request->user()->school_id)],
            'type' => ['nullable', Rule::in(['primary', 'secondary'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if ($visit->visitDiagnoses()->where('diagnosis_id', $data['diagnosis_id'])->exists()) {
            return back()->with('warning', 'That diagnosis is already on this visit.');
        }
        $type = $data['type'] ?? ($visit->visitDiagnoses()->where('type', 'primary')->exists() ? 'secondary' : 'primary');
        VisitDiagnosis::create(['visit_id' => $visit->id, 'diagnosis_id' => $data['diagnosis_id'], 'type' => $type, 'notes' => $data['notes'] ?? null, 'created_by' => $request->user()->id]);

        return $this->back($visit, 'diagnosis', 'Diagnosis added: '.Diagnosis::find($data['diagnosis_id'])->name.'.');
    }

    public function destroyDiagnosis(VisitDiagnosis $visitDiagnosis): RedirectResponse
    {
        $visit = $visitDiagnosis->visit;
        $this->guardRestricted($visit);
        $visitDiagnosis->delete();

        return $this->back($visit, 'diagnosis', 'Diagnosis removed (kept in the audit log).');
    }

    // ------------------------------------------------------------- rapid tests
    public function storeTest(Request $request, Visit $visit): RedirectResponse
    {
        $this->open($visit);
        $data = $request->validate([
            'test' => ['required', Rule::in(array_keys(Lists::rapidTests()))],
            'result' => ['required', Rule::in(array_keys(Lists::testResults()))],
            'result_value' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // pregnancy testing only where school policy allows: restricted to staff named for reproductive health
        if ($data['test'] === 'pregnancy') {
            abort_unless($request->user()->canViewRestricted('reproductive_health'), 403, 'Pregnancy testing is restricted to staff named for reproductive health.');
        }

        RapidTest::create($data + ['visit_id' => $visit->id, 'patient_id' => $visit->patient_id, 'performed_by' => $request->user()->id, 'performed_at' => now()]);

        return $this->back($visit, 'tests', 'Test result recorded.');
    }

    // --------------------------------------------------------------- treatment
    public function storeTreatment(Request $request, Visit $visit): RedirectResponse
    {
        $this->open($visit);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Lists::treatmentTypes()))],
            'description' => ['required', 'string', 'max:255'],
        ]);
        Treatment::create($data + ['visit_id' => $visit->id, 'patient_id' => $visit->patient_id, 'given_by' => $request->user()->id, 'given_at' => now()]);

        return $this->back($visit, 'treatment', 'Treatment recorded.');
    }

    // ----------------------------------------------------------------- outcome
    public function outcome(Request $request, Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(Lists::outcomes()))],
            'outcome_notes' => ['nullable', 'string', 'max:1000'],
            'follow_up_date' => ['nullable', 'date', 'after_or_equal:today'],
            'follow_up_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $visit->update($data + [
            'status' => 'completed',
            'completed_at' => now(),
            'attended_by' => $visit->attended_by ?? $request->user()->id,
            'follow_up_done_at' => null,
        ]);

        $user = $request->user();

        return match (true) {
            $data['outcome'] === 'admitted' && $user->can('sickbay.manage') && ! $visit->admission()->exists() => redirect()->route('sickbay.admit', ['visit' => $visit->id])->with('success', 'Visit completed. Choose a bed to admit the student.'),
            $data['outcome'] === 'referred' && $user->can('referrals.manage') && ! $visit->referral()->exists() => redirect()->route('referrals.create', ['visit' => $visit->id])->with('success', 'Visit completed. Complete the referral details.'),
            default => redirect()->route('visits.show', $visit)->with('success', 'Visit completed: '.Lists::outcomes()[$data['outcome']].'.'),
        };
    }

    public function reopen(Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        abort_unless($visit->status === 'completed', 422);
        $visit->update(['status' => 'with_clinician', 'completed_at' => null]);

        return $this->back($visit, 'outcome', 'Visit reopened.');
    }
}
