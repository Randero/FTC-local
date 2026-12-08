<?php

namespace App\Http\Controllers\Patients;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Guardian;
use App\Models\Patient;
use App\Models\PatientAllergy;
use App\Models\PatientCondition;
use App\Models\PatientMedication;
use App\Support\Audit;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Allergies, conditions, long-term medicines, guardians, consents and scanned documents on a patient's record. */
class RecordController extends Controller
{
    protected function back(Patient $patient, string $tab, string $message): RedirectResponse
    {
        return redirect()->route('patients.show', ['patient' => $patient, 'tab' => $tab])->with('success', $message);
    }

    // ------------------------------------------------------------------ medical profile
    public function medical(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'blood_group' => ['nullable', Rule::in(config('clinic.blood_groups'))],
            'genotype' => ['nullable', Rule::in(config('clinic.genotypes'))],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:3,300'],
            'disabilities' => ['nullable', 'string', 'max:1000'],
            'special_needs' => ['nullable', 'string', 'max:1000'],
        ]);
        $patient->update($data);

        return $this->back($patient, 'medical', 'Medical profile saved.');
    }

    // ----------------------------------------------------------------------- allergies
    protected function allergyRules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Lists::allergyTypes()))],
            'allergen' => ['required', 'string', 'max:150'],
            'severity' => ['required', Rule::in(array_keys(Lists::severities()))],
            'reaction' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function storeAllergy(Request $request, Patient $patient): RedirectResponse
    {
        $patient->allergies()->create($request->validate($this->allergyRules()) + ['recorded_by' => $request->user()->id]);

        return $this->back($patient, 'medical', 'Allergy recorded.');
    }

    public function updateAllergy(Request $request, PatientAllergy $allergy): RedirectResponse
    {
        $allergy->update($request->validate($this->allergyRules()));

        return $this->back($allergy->patient, 'medical', 'Allergy updated.');
    }

    public function destroyAllergy(PatientAllergy $allergy): RedirectResponse
    {
        $patient = $allergy->patient;
        $allergy->delete();

        return $this->back($patient, 'medical', 'Allergy removed from the record (kept in the audit log).');
    }

    // --------------------------------------------------------------------- conditions
    protected function conditionRules(): array
    {
        return [
            'category' => ['required', Rule::in(array_keys(Lists::conditionCategories()))],
            'name' => ['required', 'string', 'max:150'],
            'is_serious' => ['boolean'],
            'is_active' => ['boolean'],
            'since_year' => ['nullable', 'integer', 'between:1990,'.now()->year],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function storeCondition(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate($this->conditionRules());
        $data['is_active'] = $request->boolean('is_active', true);
        $patient->conditions()->create($data + ['recorded_by' => $request->user()->id]);

        return $this->back($patient, 'medical', 'Condition recorded.');
    }

    public function updateCondition(Request $request, PatientCondition $condition): RedirectResponse
    {
        $condition->update($request->validate($this->conditionRules()));

        return $this->back($condition->patient, 'medical', 'Condition updated.');
    }

    public function destroyCondition(PatientCondition $condition): RedirectResponse
    {
        $patient = $condition->patient;
        $condition->delete();

        return $this->back($patient, 'medical', 'Condition removed from the record.');
    }

    // -------------------------------------------------------------------- medications
    public function storeMedication(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'drug_name' => ['required', 'string', 'max:150'],
            'dose' => ['nullable', 'string', 'max:100'],
            'frequency' => ['nullable', 'string', 'max:100'],
            'indication' => ['nullable', 'string', 'max:150'],
            'started_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $patient->medications()->create($data + ['is_active' => true]);

        return $this->back($patient, 'medical', 'Long-term medicine recorded.');
    }

    public function destroyMedication(PatientMedication $medication): RedirectResponse
    {
        $patient = $medication->patient ?? Patient::query()->find($medication->patient_id);
        $medication->delete();

        return $this->back($patient, 'medical', 'Medicine removed from the record.');
    }

    // ---------------------------------------------------------------------- guardians
    protected function guardianRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_preferred' => ['boolean'],
            'is_emergency_contact' => ['boolean'],
            'family_doctor' => ['nullable', 'string', 'max:150'],
            'family_hospital' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function storeGuardian(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate($this->guardianRules());
        $guardian = $patient->guardians()->create($data);
        $this->singlePreferred($patient, $guardian);

        return $this->back($patient, 'guardians', 'Guardian added.');
    }

    public function updateGuardian(Request $request, Guardian $guardian): RedirectResponse
    {
        $guardian->update($request->validate($this->guardianRules()));
        $this->singlePreferred($guardian->patient, $guardian);

        return $this->back($guardian->patient, 'guardians', 'Guardian updated.');
    }

    public function destroyGuardian(Guardian $guardian): RedirectResponse
    {
        $patient = $guardian->patient;
        $guardian->delete();

        return $this->back($patient, 'guardians', 'Guardian removed.');
    }

    /** Only one guardian is the "preferred contact". */
    protected function singlePreferred(Patient $patient, Guardian $keep): void
    {
        if ($keep->is_preferred) {
            $patient->guardians()->where('id', '!=', $keep->id)->update(['is_preferred' => false]);
        }
    }

    // ------------------------------------------------------------------------ consent
    public function storeConsent(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Lists::consentTypes()))],
            'is_granted' => ['boolean'],
            'signed_by' => ['nullable', 'string', 'max:150'],
            'signed_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'form' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);
        $consent = $patient->consents()->create(collect($data)->except('form')->all() + ['recorded_by' => $request->user()->id]);

        if ($request->hasFile('form')) {
            $this->saveFile($request, $patient, 'form', 'consent_form', Lists::consentTypes()[$data['type']].' (signed form)', $consent);
        }

        return $this->back($patient, 'guardians', 'Consent recorded.');
    }

    // -------------------------------------------------------------------- attachments
    public function storeAttachment(Request $request, Patient $patient): RedirectResponse
    {
        $request->validate([
            'category' => ['required', Rule::in(array_keys(Lists::attachmentCategories()))],
            'title' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);
        $this->saveFile($request, $patient, 'file', $request->input('category'), $request->input('title'));

        return $this->back($patient, 'documents', 'Document uploaded.');
    }

    public function destroyAttachment(Attachment $attachment): RedirectResponse
    {
        $patient = Patient::query()->findOrFail($attachment->patient_id);
        $attachment->delete(); // soft delete: the file stays on disk

        return $this->back($patient, 'documents', 'Document removed (it is kept in the archive).');
    }

    /** Documents live on the private disk and are only served to signed-in staff with clinical rights. */
    public function showAttachment(Attachment $attachment): StreamedResponse
    {
        Audit::record('view', $attachment, 'Opened document: '.$attachment->title, null, null, $attachment->patient_id);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->response($attachment->path, $attachment->original_name, ['Content-Type' => $attachment->mime ?: 'application/octet-stream']);
    }

    protected function saveFile(Request $request, Patient $patient, string $field, string $category, string $title, $attachable = null): Attachment
    {
        $file = $request->file($field);

        return Attachment::create([
            'attachable_type' => $attachable ? $attachable->getMorphClass() : $patient->getMorphClass(),
            'attachable_id' => $attachable?->getKey() ?? $patient->id,
            'patient_id' => $patient->id,
            'category' => $category,
            'title' => $title,
            'path' => $file->store('attachments/'.$patient->id, 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);
    }
}
