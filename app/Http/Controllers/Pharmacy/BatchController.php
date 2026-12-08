<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Lists;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class BatchController extends Controller
{
    public function __construct(protected StockService $stock) {}

    public function index(Request $request): View
    {
        $band = $request->query('band');
        $days = Settings::expiryDays();

        $batches = StockBatch::query()->with('item', 'supplier')->where('quantity_remaining', '>', 0)
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('item', fn ($i) => $i->search($request->query('q')))->orWhere('batch_no', 'like', '%'.$request->query('q').'%')))
            ->when($band === 'expired', fn ($q) => $q->expired())
            ->when($band && str_starts_with($band, 'd'), fn ($q) => $q->whereDate('expires_on', '>=', today())->whereDate('expires_on', '<=', today()->addDays((int) substr($band, 1))))
            ->when($band === 'quarantined', fn ($q) => $q->where('is_quarantined', true))
            ->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')
            ->paginate(40)->withQueryString();

        return view('pharmacy.batches.index', [
            'batches' => $batches, 'band' => $band, 'days' => $days,
            'expiredCount' => StockBatch::query()->expired()->where('quantity_remaining', '>', 0)->count(),
        ]);
    }

    public function adjust(Request $request, StockBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['damaged', 'expired', 'returned', 'adjusted', 'transferred'])],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'direction' => ['nullable', Rule::in(['in', 'out'])],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        // damaged, expired, returned (to supplier) and transferred always reduce stock; "adjusted" can go either way
        $delta = ($data['type'] === 'adjusted' && ($data['direction'] ?? 'out') === 'in') ? $data['quantity'] : -$data['quantity'];

        try {
            $this->stock->adjust($batch, $delta, $data['type'], $data['reason'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Stock updated: '.Lists::movementTypes()[$data['type']].' '.rtrim(rtrim(number_format($data['quantity'], 2), '0'), '.').' '.$batch->item->unit.'.');
    }

    public function quarantine(StockBatch $batch): RedirectResponse
    {
        $batch->update(['is_quarantined' => ! $batch->is_quarantined]);

        return back()->with('success', $batch->is_quarantined ? 'Batch quarantined. It cannot be dispensed.' : 'Batch released for dispensing.');
    }

    public function writeOffExpired(Request $request): RedirectResponse
    {
        $n = $this->stock->writeOffExpired($request->user()->id);

        return back()->with('success', $n ? "$n expired batch".($n > 1 ? 'es' : '').' written off.' : 'There were no expired batches to write off.');
    }

    public function movements(Request $request): View
    {
        $movements = StockMovement::query()->with('item', 'user', 'batch')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('item'), fn ($q) => $q->where('item_id', $request->query('item')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest('created_at')->latest('id')->paginate(40)->withQueryString();

        return view('pharmacy.batches.movements', [
            'movements' => $movements,
            'items' => Item::query()->withTrashed()->orderBy('generic_name')->get(['id', 'generic_name', 'strength', 'form'])->mapWithKeys(fn ($i) => [$i->id => trim($i->generic_name.' '.$i->strength.' '.$i->form)])->all(),
        ]);
    }
}
