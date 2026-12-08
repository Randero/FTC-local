<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\HomeMedicine;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Medicines a student brings from home, kept and given by the clinic on the parent's instructions. */
class HomeMedicineController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'active');
        $medicines = HomeMedicine::query()->with('patient.schoolClass', 'patient.arm', 'receiver')
            ->when($status === 'active', fn ($q) => $q->whereIn('status', ['stored', 'in_use']))
            ->when($status !== 'active' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('patient', fn ($p) => $p->search($request->query('q')))->orWhere('name', 'like', '%'.$request->query('q').'%')))
            ->latest('received_on')->latest('id')->paginate(25)->withQueryString();

        return view('pharmacy.medication.home', ['medicines' => $medicines, 'status' => $status]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', Rule::exists('patients', 'id')->where('school_id', $request->user()->school_id)],
            'name' => ['required', 'string', 'max:150'],
            'strength' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:20'],
            'quantity_received' => ['required', 'numeric', 'gt:0'],
            'parent_instructions' => ['nullable', 'string', 'max:1000'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'received_from' => ['nullable', 'string', 'max:150'],
            'expires_on' => ['nullable', 'date'],
            'storage_location' => ['nullable', 'string', 'max:100'],
        ]);

        $med = HomeMedicine::create($data + ['quantity_remaining' => $data['quantity_received'], 'status' => 'stored', 'received_by' => $request->user()->id]);

        return redirect()->route('home-medicines.index')->with('success', "{$med->name} recorded for {$med->patient->first_name}. Create a dose schedule so it is given on time.");
    }

    public function update(Request $request, HomeMedicine $homeMedicine): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lists::homeMedicineStatuses()))],
            'quantity_remaining' => ['required', 'numeric', 'min:0'],
        ]);
        $homeMedicine->update($data);

        return back()->with('success', 'Home medicine updated.');
    }
}
