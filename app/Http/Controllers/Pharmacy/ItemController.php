<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\StockMovement;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = Item::query()->withBalances()
            ->when($request->filled('q'), fn ($q) => $q->search($request->query('q')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->query('category')))
            ->when(! $request->boolean('inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('type')->orderBy('generic_name')->get();

        $all = $items;
        $items = match ($request->query('stock')) {
            'low' => $items->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level),
            'out' => $items->filter(fn ($i) => $i->usableQty() <= 0),
            'expiring' => $items->filter(fn ($i) => $i->next_expiry && \Carbon\Carbon::parse($i->next_expiry)->lte(today()->addDays(90))),
            'ok' => $items->filter(fn ($i) => $i->usableQty() > $i->reorder_level),
            default => $items,
        };

        return view('pharmacy.items.index', [
            'items' => $this->paginateCollection($items->values(), 40),
            'counts' => [
                'all' => $all->count(),
                'low' => $all->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level)->count(),
                'out' => $all->filter(fn ($i) => $i->usableQty() <= 0)->count(),
                'expiring' => $all->filter(fn ($i) => $i->next_expiry && \Carbon\Carbon::parse($i->next_expiry)->lte(today()->addDays(90)))->count(),
            ],
            'categories' => Item::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'value' => (float) DB::table('stock_batches')->where('school_id', auth()->user()->school_id)->where('quantity_remaining', '>', 0)->selectRaw('COALESCE(SUM(quantity_remaining * unit_cost), 0) as v')->value('v'),
        ]);
    }

    public function create(): View
    {
        return view('pharmacy.items.form', ['item' => new Item(['type' => 'drug', 'unit' => 'tablet', 'track_expiry' => true, 'is_active' => true]), 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $item = Item::create($this->validated($request));

        return redirect()->route('items.show', $item)->with('success', $item->display_name.' added to the catalogue. Receive stock to make it available.');
    }

    public function show(Item $item): View
    {
        $item->loadMissing([]);
        $batches = $item->batches()->with('supplier')->orderByRaw('CASE WHEN quantity_remaining > 0 THEN 0 ELSE 1 END')->orderBy('expires_on')->get();
        $movements = StockMovement::query()->with('user', 'batch')->where('item_id', $item->id)->latest('created_at')->limit(25)->get();

        $months = collect(range(5, 0))->map(fn ($i) => today()->startOfMonth()->subMonths($i));
        $used = StockMovement::query()->where('item_id', $item->id)->where('type', 'dispensed')->whereDate('created_at', '>=', $months->first())->get(['quantity', 'created_at'])
            ->groupBy(fn ($m) => $m->created_at->format('Y-m'))->map(fn ($g) => (float) -$g->sum('quantity'));

        return view('pharmacy.items.show', [
            'item' => $item,
            'batches' => $batches,
            'movements' => $movements,
            'usable' => (float) $item->batches()->usable()->sum('quantity_remaining'),
            'onHand' => (float) $item->batches()->sum('quantity_remaining'),
            'chart' => ['type' => 'bar', 'labels' => $months->map(fn ($m) => $m->format('M'))->all(), 'datasets' => [['label' => 'Dispensed', 'data' => $months->map(fn ($m) => $used[$m->format('Y-m')] ?? 0)->all(), 'color' => 'teal']]],
        ]);
    }

    public function edit(Item $item): View
    {
        return view('pharmacy.items.form', ['item' => $item, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $item->update($this->validated($request));

        return redirect()->route('items.show', $item)->with('success', 'Catalogue entry updated.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->batches()->where('quantity_remaining', '>', 0)->exists()) {
            return back()->with('error', 'This item still has stock. Write the stock off or turn it inactive instead.');
        }
        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item archived.');
    }

    protected function categories()
    {
        return Item::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Lists::itemTypes()))],
            'generic_name' => ['required', 'string', 'max:150'],
            'brand_name' => ['nullable', 'string', 'max:150'],
            'form' => ['nullable', 'string', 'max:30'],
            'strength' => ['nullable', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:20'],
            'category' => ['nullable', 'string', 'max:60'],
            'drug_class' => ['nullable', 'string', 'max:60'],
            'strength_mg' => ['nullable', 'numeric', 'min:0'],
            'max_single_mg_per_kg' => ['nullable', 'numeric', 'min:0'],
            'max_daily_mg_per_kg' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'track_expiry' => ['boolean'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);
        $data['unit_cost'] ??= 0;
        $data['track_expiry'] = $request->boolean('track_expiry');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
