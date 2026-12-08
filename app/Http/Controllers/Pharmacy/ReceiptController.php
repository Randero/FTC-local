<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.receipts.index', [
            'receipts' => StockReceipt::query()->with('supplier', 'receiver')->withCount('batches')->latest('received_on')->latest('id')->paginate(25),
        ]);
    }

    public function show(StockReceipt $receipt): View
    {
        $receipt->load('supplier', 'receiver', 'batches.item');

        return view('pharmacy.receipts.show', ['receipt' => $receipt]);
    }

    public function create(Request $request): View
    {
        return view('pharmacy.receipts.create', [
            'suppliers' => Supplier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'items' => Item::query()->active()->orderBy('type')->orderBy('generic_name')->get()->map(fn ($i) => [
                'id' => $i->id, 'name' => $i->full_label, 'unit' => $i->unit, 'cost' => $i->unit_cost, 'expiry' => (bool) $i->track_expiry, 'type' => $i->type,
            ])->values(),
            'preselect' => $request->query('item'),
        ]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('school_id', $request->user()->school_id)],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.item_id' => ['required', Rule::exists('items', 'id')->where('school_id', $request->user()->school_id)],
            'lines.*.batch_no' => ['required', 'string', 'max:60'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0'],
            'lines.*.manufactured_on' => ['nullable', 'date'],
            'lines.*.expires_on' => ['nullable', 'date'],
        ], [
            'lines.required' => 'Add at least one item.',
            'lines.*.batch_no.required' => 'Every line needs a batch number.',
            'lines.*.quantity.gt' => 'Quantities must be more than zero.',
        ]);

        // Items that expire must carry an expiry date, and it cannot already be past: that stock could never be dispensed.
        $items = Item::query()->whereIn('id', collect($data['lines'])->pluck('item_id'))->get()->keyBy('id');
        $errors = [];
        foreach ($data['lines'] as $i => $line) {
            $item = $items[$line['item_id']];
            if ($item->track_expiry && empty($line['expires_on'])) {
                $errors["lines.$i.expires_on"] = "{$item->generic_name}: enter the expiry date.";
            } elseif (! empty($line['expires_on']) && \Carbon\Carbon::parse($line['expires_on'])->lt(today())) {
                $errors["lines.$i.expires_on"] = "{$item->generic_name}: this batch has already expired and cannot be received.";
            }
            if (! empty($line['manufactured_on']) && ! empty($line['expires_on']) && $line['manufactured_on'] > $line['expires_on']) {
                $errors["lines.$i.manufactured_on"] = "{$item->generic_name}: manufacture date is after the expiry date.";
            }
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        $receipt = $stock->receive(
            collect($data)->only(['supplier_id', 'invoice_no', 'received_on', 'notes'])->all(),
            collect($data['lines'])->map(fn ($l) => $l + ['unit_cost' => $l['unit_cost'] ?? 0])->all(),
            $request->user()->id,
        );

        return redirect()->route('receipts.show', $receipt)->with('success', 'Stock received: '.count($data['lines']).' line'.(count($data['lines']) > 1 ? 's' : '').' added as '.$receipt->receipt_no.'.');
    }
}
