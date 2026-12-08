<?php

namespace App\Http\Controllers\Immunisation;

use App\Http\Controllers\Controller;
use App\Models\Immunisation;
use App\Models\Patient;
use App\Models\SchoolClass;
use App\Models\VaccinationCampaign;
use App\Models\Vaccine;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** School vaccination drives: plan one, then tick off the students vaccinated on the day. */
class CampaignController extends Controller
{
    public function index(): View
    {
        return view('immunisations.campaigns', [
            'campaigns' => VaccinationCampaign::query()->with('vaccine')->withCount('immunisations')->orderByDesc('campaign_date')->get(),
            'vaccines' => Vaccine::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'vaccine_id' => ['required', 'exists:vaccines,id'],
            'campaign_date' => ['required', 'date'],
            'target_group' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(array_keys(Lists::campaignStatuses()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $campaign = VaccinationCampaign::create($data + ['status' => $data['status'] ?? 'planned', 'created_by' => $request->user()->id]);

        return redirect()->route('campaigns.show', $campaign)->with('success', 'Campaign created. Select a class to record who was vaccinated.');
    }

    public function update(Request $request, VaccinationCampaign $campaign): RedirectResponse
    {
        $campaign->update($request->validate($this->rules()));

        return back()->with('success', 'Campaign updated.');
    }

    public function show(Request $request, VaccinationCampaign $campaign): View
    {
        $campaign->load('vaccine');
        $classId = $request->query('class');

        $done = Immunisation::query()->with('patient.schoolClass', 'patient.arm')->where('campaign_id', $campaign->id)->latest('id')->get();
        $already = Immunisation::query()->where('vaccine_id', $campaign->vaccine_id)->pluck('dose_number', 'patient_id');

        $candidates = $classId ? Patient::query()->active()->where('type', 'student')->where('school_class_id', $classId)->with('schoolClass', 'arm')->orderBy('last_name')->get()
            ->reject(fn ($p) => $done->contains('patient_id', $p->id)) : collect();

        return view('immunisations.campaign', [
            'campaign' => $campaign, 'done' => $done, 'candidates' => $candidates, 'classId' => $classId, 'already' => $already,
            'classes' => SchoolClass::query()->ordered()->pluck('name', 'id'),
            'students' => Patient::query()->active()->where('type', 'student')->count(),
        ]);
    }

    public function record(Request $request, VaccinationCampaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'patient_ids' => ['required', 'array', 'min:1'],
            'patient_ids.*' => ['integer', 'exists:patients,id'],
            'batch_no' => ['nullable', 'string', 'max:60'],
            'site' => ['nullable', 'string', 'max:30'],
            'given_on' => ['required', 'date', 'before_or_equal:today'],
        ], ['patient_ids.required' => 'Tick at least one student.']);

        $vaccine = $campaign->vaccine;
        $count = 0;
        foreach ($data['patient_ids'] as $pid) {
            $next = Immunisation::query()->where('patient_id', $pid)->where('vaccine_id', $vaccine->id)->max('dose_number') + 1;
            if ($next > $vaccine->doses_required) {
                continue; // already completed
            }
            Immunisation::create([
                'patient_id' => $pid, 'vaccine_id' => $vaccine->id, 'campaign_id' => $campaign->id, 'dose_number' => $next, 'given_on' => $data['given_on'],
                'batch_no' => $data['batch_no'] ?? null, 'site' => $data['site'] ?? null, 'given_by' => $request->user()->id, 'given_by_name' => $request->user()->name, 'source' => 'campaign',
                'next_due_on' => ($next < $vaccine->doses_required && $vaccine->interval_days) ? \Carbon\Carbon::parse($data['given_on'])->addDays($vaccine->interval_days) : null,
            ]);
            $count++;
        }
        if ($campaign->status === 'planned') {
            $campaign->update(['status' => 'ongoing']);
        }

        return back()->with('success', "$count student".($count == 1 ? '' : 's').' recorded as vaccinated.');
    }
}
