<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = Supplier::query()->withCount('receipts')->withSum('receipts as spend', 'total_cost')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->query('q').'%'))
            ->orderBy('name')->get();

        return view('pharmacy.suppliers.index', ['suppliers' => $suppliers]);
    }

    public function show(Supplier $supplier): View
    {
        return view('pharmacy.suppliers.show', [
            'supplier' => $supplier,
            'receipts' => $supplier->receipts()->withCount('batches')->latest('received_on')->paginate(20),
        ]);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($request->validate($this->rules()) + ['is_active' => true]);

        return redirect()->route('suppliers.index')->with('success', 'Supplier added.');
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Supplier updated.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Supplier archived. Purchase history is kept.');
    }
}
