<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\StockBatch;
use App\Models\Stocktake;
use App\Services\StockService;
use App\Support\Sequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Physical stock count: count every batch, review variances, then finalise to post the adjustments. */
class StocktakeController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.stocktakes.index', [
            'stocktakes' => Stocktake::query()->with('creator', 'finaliser')->withCount('lines')->latest('counted_on')->latest('id')->paginate(20),
            'hasDraft' => Stocktake::query()->where('status', 'draft')->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:150'], 'counted_on' => ['required', 'date'], 'notes' => ['nullable', 'string', 'max:500']]);

        $stocktake = DB::transaction(function () use ($data, $request) {
            $st = Stocktake::create($data + ['reference' => Sequence::next('stocktake', 'ST', 4, true), 'status' => 'draft', 'created_by' => $request->user()->id]);
            StockBatch::query()->with('item')->where('quantity_remaining', '>', 0)->get()->each(fn ($b) => $st->lines()->create([
                'item_id' => $b->item_id, 'batch_id' => $b->id, 'system_qty' => $b->quantity_remaining, 'unit_cost' => $b->unit_cost,
            ]));

            return $st;
        });

        return redirect()->route('stocktakes.show', $stocktake)->with('success', 'Stock-take started. Count each batch and enter the quantity you find.');
    }

    public function show(Request $request, Stocktake $stocktake): View
    {
        $lines = $stocktake->lines()->with('item', 'batch')->get()->sortBy(fn ($l) => $l->item->generic_name.'|'.($l->batch?->expires_on?->format('Y-m-d') ?? '9999'))->values();
        $counted = $lines->whereNotNull('counted_qty');
        $variances = $counted->filter(fn ($l) => abs($l->counted_qty - $l->system_qty) > 0.0001);

        return view('pharmacy.stocktakes.show', [
            'stocktake' => $stocktake, 'lines' => $lines,
            'progress' => ['counted' => $counted->count(), 'total' => $lines->count()],
            'varianceCount' => $variances->count(),
            'shortage' => $variances->filter(fn ($l) => $l->counted_qty < $l->system_qty)->sum(fn ($l) => ($l->system_qty - $l->counted_qty) * $l->unit_cost),
            'surplus' => $variances->filter(fn ($l) => $l->counted_qty > $l->system_qty)->sum(fn ($l) => ($l->counted_qty - $l->system_qty) * $l->unit_cost),
        ]);
    }

    public function update(Request $request, Stocktake $stocktake): RedirectResponse
    {
        $this->saveCounts($request, $stocktake);

        return back()->with('success', 'Counts saved.');
    }

    protected function saveCounts(Request $request, Stocktake $stocktake): void
    {
        abort_if($stocktake->isFinal(), 422, 'This stock-take is finalised.');
        $data = $request->validate(['counts' => ['array'], 'counts.*' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'array'], 'notes.*' => ['nullable', 'string', 'max:255']]);

        foreach ($stocktake->lines as $line) {
            $count = $data['counts'][$line->id] ?? null;
            $line->update([
                'counted_qty' => ($count === null || $count === '') ? null : $count,
                'variance' => ($count === null || $count === '') ? null : $count - $line->system_qty,
                'note' => $data['notes'][$line->id] ?? $line->note,
            ]);
        }
    }

    public function finalise(Request $request, Stocktake $stocktake, StockService $stock): RedirectResponse
    {
        $this->saveCounts($request, $stocktake);
        $stocktake->load('lines.batch');

        DB::transaction(function () use ($stocktake, $stock, $request) {
            foreach ($stocktake->lines as $line) {
                if ($line->counted_qty === null || ! $line->batch) {
                    continue;
                }
                $delta = $line->counted_qty - $line->batch->quantity_remaining;
                if (abs($delta) > 0.0001) {
                    $stock->adjust($line->batch, $delta, 'stocktake', 'Stock-take '.$stocktake->reference.($line->note ? ': '.$line->note : ''), $request->user()->id, $stocktake);
                }
            }
            $stocktake->update(['status' => 'finalised', 'finalised_by' => $request->user()->id, 'finalised_at' => now()]);
        });

        return redirect()->route('stocktakes.show', $stocktake)->with('success', 'Stock-take finalised. Stock balances now match the count.');
    }
}
