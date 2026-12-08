<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\ExcuseSlip;
use App\Models\Visit;
use App\Support\Audit;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Excuse slips tell teachers a student is excused: the reason is deliberately general, never the diagnosis. */
class ExcuseSlipController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('show', 'current');
        $slips = ExcuseSlip::query()->with('patient.schoolClass', 'patient.arm', 'issuer')
            ->when($filter === 'current', fn ($q) => $q->whereDate('from_date', '<=', today())->whereDate('to_date', '>=', today()))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('patient', fn ($p) => $p->search($request->query('q'))))
            ->latest('from_date')->latest('id')->paginate(30)->withQueryString();

        return view('excuse-slips.index', ['slips' => $slips, 'filter' => $filter]);
    }

    public function store(Request $request, Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Lists::excuseTypes()))],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $slip = ExcuseSlip::create($data + [
            'slip_no' => Sequence::next('slip_no', 'EX', 5, true),
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'issued_by' => $request->user()->id,
            'reason' => ($data['reason'] ?? null) ?: 'Medical: seen at the school clinic',
        ]);

        return redirect()->route('excuse-slips.print', $slip)->with('success', 'Excuse slip created. Print it for the student.');
    }

    public function print(ExcuseSlip $slip): View
    {
        $slip->load('patient.schoolClass', 'patient.arm', 'patient.house', 'issuer.role');
        Audit::print($slip, "excuse slip {$slip->slip_no}", $slip->patient_id);

        return view('excuse-slips.print', ['slip' => $slip, 'back' => $slip->visit_id ? route('visits.show', $slip->visit_id) : route('excuse-slips.index')]);
    }

    public function destroy(ExcuseSlip $slip): RedirectResponse
    {
        $slip->delete();

        return back()->with('success', 'Excuse slip withdrawn.');
    }
}
