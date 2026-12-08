<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\ParentContact;
use App\Models\Visit;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** A log of every time the clinic reached a parent or guardian (call, SMS, WhatsApp, in person). */
class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $contacts = ParentContact::query()->with('patient.schoolClass', 'patient.arm', 'guardian', 'contactedBy')
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->query('method')))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('q'))))
            ->latest('contacted_at')->paginate(30)->withQueryString();

        return view('contacts.index', ['contacts' => $contacts]);
    }

    protected function rules(): array
    {
        return [
            'guardian_id' => ['nullable', 'exists:guardians,id'],
            'method' => ['required', Rule::in(array_keys(Lists::contactMethods()))],
            'purpose' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:2000'],
            'outcome' => ['nullable', 'string', 'max:255'],
            'contacted_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    public function store(Request $request, Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        $data = $request->validate($this->rules());
        ParentContact::create($data + ['patient_id' => $visit->patient_id, 'visit_id' => $visit->id, 'contacted_by' => $request->user()->id, 'contacted_at' => $data['contacted_at'] ?? now()]);

        return redirect()->route('visits.show', $visit)->withFragment('contacts')->with('success', 'Parent contact logged.');
    }

    public function storeStandalone(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + ['patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)]]);
        $patient = Patient::query()->findOrFail($data['patient_id']);
        ParentContact::create($data + ['contacted_by' => $request->user()->id, 'contacted_at' => $data['contacted_at'] ?? now()]);

        return back()->with('success', "Contact with {$patient->first_name}'s guardian logged.");
    }
}
