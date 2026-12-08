<?php

namespace App\Http\Controllers\Laboratory;

use App\Http\Controllers\Controller;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Laboratory: order tests (from a visit or directly), collect samples, enter results, print the result slip. */
class LabController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');
        $term = trim((string) $request->query('q', ''));

        $query = LabRequest::query()->with('patient.schoolClass', 'patient.arm', 'items.test', 'requester')
            ->when($status === 'open', fn ($q) => $q->whereIn('status', ['requested', 'collected']))
            ->when(in_array($status, ['completed', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('request_no', 'like', "%$term%")
                ->orWhereHas('patient', fn ($p) => $p->where('first_name', 'like', "%$term%")->orWhere('last_name', 'like', "%$term%")->orWhere('admission_no', 'like', "%$term%")->orWhere('clinic_no', 'like', "%$term%"))));

        $status === 'open'
            ? $query->orderByRaw("case when priority = 'urgent' then 0 else 1 end")->orderBy('requested_at')
            : $query->orderByDesc('requested_at');

        $counts = LabRequest::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('laboratory.index', [
            'requests' => $query->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => ['open' => ($counts['requested'] ?? 0) + ($counts['collected'] ?? 0), 'completed' => $counts['completed'] ?? 0, 'cancelled' => $counts['cancelled'] ?? 0],
        ]);
    }

    public function create(Request $request): View
    {
        $patient = $request->filled('patient') ? Patient::query()->find($request->query('patient')) : null;
        $visit = $request->filled('visit') ? Visit::query()->find($request->query('visit')) : null;
        if ($visit && ! $patient) {
            $patient = $visit->patient;
        }

        return view('laboratory.create', [
            'patient' => $patient,
            'visit' => $visit && $patient && $visit->patient_id === $patient->id ? $visit : null,
            'tests' => LabTest::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get()->groupBy('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'visit_id' => ['nullable', 'exists:visits,id'],
            'tests' => ['required', 'array', 'min:1'],
            'tests.*' => ['integer', Rule::exists('lab_tests', 'id')->where('is_active', true)],
            'priority' => ['required', Rule::in(['routine', 'urgent'])],
            'clinical_notes' => ['nullable', 'string', 'max:1000'],
        ], ['tests.required' => 'Tick at least one test.', 'tests.min' => 'Tick at least one test.']);

        if (! empty($data['visit_id']) && Visit::query()->whereKey($data['visit_id'])->value('patient_id') != $data['patient_id']) {
            throw ValidationException::withMessages(['visit_id' => 'That visit belongs to a different patient.']);
        }

        $labRequest = LabRequest::create([
            'request_no' => Sequence::next('lab_no', 'LAB', 5, true),
            'patient_id' => $data['patient_id'], 'visit_id' => $data['visit_id'] ?? null,
            'requested_by' => $request->user()->id, 'priority' => $data['priority'], 'clinical_notes' => $data['clinical_notes'] ?? null,
            'status' => 'requested', 'requested_at' => now(),
        ]);
        foreach (array_unique($data['tests']) as $testId) {
            LabRequestItem::create(['lab_request_id' => $labRequest->id, 'lab_test_id' => $testId]);
        }

        return redirect()->route('lab.show', $labRequest)->with('success', 'Laboratory request '.$labRequest->request_no.' created.');
    }

    public function show(LabRequest $labRequest): View
    {
        $labRequest->load('patient.schoolClass', 'patient.arm', 'visit', 'requester', 'collector', 'items.resulter');
        Audit::view($labRequest, 'Opened laboratory request '.$labRequest->request_no);

        return view('laboratory.show', ['lab' => $labRequest]);
    }

    public function collect(Request $request, LabRequest $labRequest): RedirectResponse
    {
        if ($labRequest->status !== 'requested') {
            return back()->with('error', 'A sample can only be marked collected on a new request.');
        }
        $labRequest->forceFill(['status' => 'collected', 'collected_at' => now(), 'collected_by' => $request->user()->id])->save();

        return back()->with('success', 'Sample marked as collected.');
    }

    public function results(Request $request, LabRequest $labRequest): RedirectResponse
    {
        abort_if($labRequest->status === 'cancelled', 403, 'This request was cancelled.');
        $labRequest->load('items.test');

        $input = $request->validate([
            'results' => ['nullable', 'array'], 'results.*.value' => ['nullable', 'string', 'max:500'],
            'results.*.comment' => ['nullable', 'string', 'max:500'], 'results.*.abnormal' => ['nullable', 'boolean'],
        ])['results'] ?? [];

        $errors = [];
        $changed = 0;
        foreach ($labRequest->items as $item) {
            $row = $input[$item->id] ?? null;
            if ($row === null) {
                continue;
            }
            $value = trim((string) ($row['value'] ?? ''));
            $comment = trim((string) ($row['comment'] ?? '')) ?: null;
            $test = $item->test;

            if ($value === '') {
                // nothing typed: keep an existing result as it is, only update the comment
                if ($item->resulted_at && $comment !== $item->comment) {
                    $item->update(['comment' => $comment]);
                }

                continue;
            }
            if ($test->result_type === 'numeric' && ! is_numeric(str_replace(',', '.', $value))) {
                $errors["results.{$item->id}.value"] = $test->name.': enter a number.';

                continue;
            }
            if ($test->result_type === 'choice' && $test->optionList() && ! in_array($value, $test->optionList(), true)) {
                $errors["results.{$item->id}.value"] = $test->name.': choose one of the listed answers.';

                continue;
            }

            [$numeric, $flag] = $test->interpret($value);
            if ($test->result_type === 'text' && ! empty($row['abnormal'])) {
                $flag = 'abnormal';
            }
            $unchanged = $item->resulted_at && $item->result_value === $value && $item->flag === $flag && $item->comment === $comment;
            if ($unchanged) {
                continue;
            }
            $item->update([
                'result_value' => $value, 'result_numeric' => $numeric, 'flag' => $flag, 'comment' => $comment,
                'resulted_by' => $request->user()->id, 'resulted_at' => now(),
            ]);
            $changed++;
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $labRequest->refreshStatus();
        Audit::record('update', $labRequest, $changed.' laboratory result(s) entered on '.$labRequest->request_no);

        return back()->with('success', $changed ? ($labRequest->fresh()->status === 'completed' ? 'Results saved. The request is complete.' : 'Results saved.') : 'Nothing new to save.');
    }

    public function cancel(Request $request, LabRequest $labRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        if ($labRequest->status === 'completed') {
            return back()->with('error', 'A completed request cannot be cancelled. Results are part of the health record.');
        }
        $labRequest->forceFill(['status' => 'cancelled', 'cancelled_reason' => $data['reason']])->save();

        return redirect()->route('lab.index')->with('success', 'Request cancelled.');
    }

    public function print(LabRequest $labRequest): View
    {
        $labRequest->load('patient.schoolClass', 'patient.arm', 'requester', 'collector', 'items.resulter');
        Audit::print($labRequest, 'laboratory report '.$labRequest->request_no);

        return view('laboratory.print', ['lab' => $labRequest]);
    }
}
