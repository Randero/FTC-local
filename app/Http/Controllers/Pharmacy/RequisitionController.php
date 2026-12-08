<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\Requisition;
use App\Support\Lists;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Purchase requests to the bursar: draft → submitted → approved/rejected → ordered → received. */
class RequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $this->requireAny('pharmacy.requisitions', 'pharmacy.approve');
        $requisitions = Requisition::query()->with('requester', 'decider')->withCount('lines')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->latest('requested_on')->latest('id')->paginate(25)->withQueryString();

        return view('pharmacy.requisitions.index', [
            'requisitions' => $requisitions,
            'counts' => Requisition::query()->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function create(Request $request): View
    {
        $items = Item::query()->active()->withBalances()->orderBy('type')->orderBy('generic_name')->get();
        $prefill = [];
        if ($request->query('from') === 'low') {
            $prefill = $items->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level)
                ->map(fn ($i) => ['item_id' => $i->id, 'description' => $i->full_label, 'quantity' => max(1, ceil($i->reorder_level * 2 - $i->usableQty())), 'unit_cost' => $i->unit_cost])->values()->all();
        } elseif ($request->filled('item')) {
            $i = $items->firstWhere('id', (int) $request->query('item'));
            $prefill = $i ? [['item_id' => $i->id, 'description' => $i->full_label, 'quantity' => max(1, ceil($i->reorder_level * 2 - $i->usableQty())), 'unit_cost' => $i->unit_cost]] : [];
        }

        return view('pharmacy.requisitions.create', [
            'items' => $items->map(fn ($i) => ['id' => $i->id, 'name' => $i->full_label, 'unit' => $i->unit, 'cost' => $i->unit_cost, 'stock' => $i->usableQty()])->values(),
            'prefill' => old('lines', $prefill),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'needed_by' => ['nullable', 'date', 'after_or_equal:today'],
            'justification' => ['nullable', 'string', 'max:1000'],
            'submit' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['nullable', 'exists:items,id'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
        ], ['lines.required' => 'Add at least one item to request.']);

        $req = DB::transaction(function () use ($data, $request) {
            $total = collect($data['lines'])->sum(fn ($l) => $l['quantity'] * ($l['unit_cost'] ?? 0));
            $req = Requisition::create([
                'requisition_no' => Sequence::next('requisition_no', 'REQ', 4, true),
                'status' => $request->boolean('submit') ? 'submitted' : 'draft',
                'requested_by' => $request->user()->id,
                'requested_on' => today(),
                'needed_by' => $data['needed_by'] ?? null,
                'justification' => $data['justification'] ?? null,
                'estimated_total' => $total,
            ]);
            foreach ($data['lines'] as $l) {
                $req->lines()->create(['item_id' => $l['item_id'] ?? null, 'description' => $l['description'], 'quantity' => $l['quantity'], 'unit_cost' => $l['unit_cost'] ?? 0]);
            }

            return $req;
        });

        return redirect()->route('requisitions.show', $req)->with('success', $req->status === 'submitted' ? 'Requisition sent to the bursar for approval.' : 'Requisition saved as a draft.');
    }

    public function show(Requisition $requisition): View
    {
        $this->requireAny('pharmacy.requisitions', 'pharmacy.approve');
        $requisition->load('lines.item', 'requester', 'decider');

        return view('pharmacy.requisitions.show', ['requisition' => $requisition]);
    }

    public function submit(Requisition $requisition): RedirectResponse
    {
        abort_unless($requisition->status === 'draft', 422);
        $requisition->update(['status' => 'submitted']);

        return back()->with('success', 'Requisition submitted for approval.');
    }

    public function decide(Request $request, Requisition $requisition): RedirectResponse
    {
        abort_unless($requisition->status === 'submitted', 422, 'Only submitted requisitions can be approved or rejected.');
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'decision_note' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('decision') === 'rejected')]]);

        $requisition->update(['status' => $data['decision'], 'decided_by' => $request->user()->id, 'decided_at' => now(), 'decision_note' => $data['decision_note'] ?? null]);

        return back()->with('success', 'Requisition '.$data['decision'].'.');
    }

    public function progress(Request $request, Requisition $requisition): RedirectResponse
    {
        $to = $request->validate(['to' => ['required', Rule::in(['ordered', 'received', 'cancelled'])]])['to'];
        $allowed = ['ordered' => ['approved'], 'received' => ['ordered', 'approved'], 'cancelled' => ['draft', 'submitted', 'approved']];
        abort_unless(in_array($requisition->status, $allowed[$to], true), 422, 'That step is not available for this requisition.');
        $requisition->update(['status' => $to]);

        return back()->with('success', 'Requisition marked '.strtolower(Lists::requisitionStatuses()[$to]).'.'.($to === 'received' ? ' Record the delivery under Receive stock.' : ''));
    }
}
