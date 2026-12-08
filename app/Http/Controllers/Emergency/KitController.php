<?php

namespace App\Http\Controllers\Emergency;

use App\Http\Controllers\Controller;
use App\Models\FirstAidKit;
use App\Models\FirstAidRestock;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** First-aid boxes around the school (hostels, sports field, labs): contents, expiry and restocking. */
class KitController extends Controller
{
    public function index(): View
    {
        return view('emergency.kits', ['kits' => FirstAidKit::query()->with('items')->orderBy('name')->get()]);
    }

    public function show(FirstAidKit $kit): View
    {
        $kit->load('items', 'restocks.restocker');

        return view('emergency.kit', ['kit' => $kit]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150'], 'location' => ['required', 'string', 'max:150'], 'custodian' => ['nullable', 'string', 'max:150']]);
        $kit = FirstAidKit::create($data + ['status' => 'ok']);
        foreach ([['Adhesive plasters', 20], ['Sterile gauze swabs (pack)', 6], ['Crepe bandage 7.5 cm', 3], ['Triangular bandage', 2], ['Disposable gloves (pairs)', 6], ['Antiseptic solution', 1], ['Cotton wool', 1], ['Scissors', 1], ['Thermometer', 1]] as [$n, $q]) {
            $kit->items()->create(['name' => $n, 'expected_qty' => $q, 'current_qty' => $q]);
        }

        return redirect()->route('kits.show', $kit)->with('success', 'Kit added with a standard list of contents. Edit the list to match the box.');
    }

    public function update(Request $request, FirstAidKit $kit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'], 'location' => ['required', 'string', 'max:150'], 'custodian' => ['nullable', 'string', 'max:150'],
            'new_item' => ['nullable', 'string', 'max:150'], 'new_expected' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);
        $kit->update(collect($data)->only(['name', 'location', 'custodian'])->all());
        if (! empty($data['new_item'])) {
            $kit->items()->create(['name' => $data['new_item'], 'expected_qty' => $data['new_expected'] ?? 1, 'current_qty' => 0]);
        }

        return back()->with('success', 'Kit updated.');
    }

    /** A check or restock: record what is in the box now and when each item expires. */
    public function restock(Request $request, FirstAidKit $kit): RedirectResponse
    {
        $data = $request->validate([
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'expires' => ['nullable', 'array'], 'expires.*' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($kit, $data, $request) {
            $changes = [];
            foreach ($kit->items as $item) {
                $new = $data['qty'][$item->id] ?? null;
                $exp = $data['expires'][$item->id] ?? null;
                if ($new !== null && $new !== '' && (int) $new !== $item->current_qty) {
                    $changes[] = $item->name.': '.$item->current_qty.' → '.$new;
                    $item->current_qty = (int) $new;
                }
                $item->expires_on = $exp ?: null;
                $item->save();
            }
            $kit->load('items');
            $kit->update(['last_checked_on' => today(), 'status' => ($kit->shortages() > 0 || $kit->expiring() > 0) ? 'needs_restock' : 'ok']);
            FirstAidRestock::create(['first_aid_kit_id' => $kit->id, 'restocked_on' => today(), 'restocked_by' => $request->user()->id, 'notes' => trim(($data['notes'] ?? '').($changes ? "\n".implode('; ', $changes) : ''))]);
        });

        return back()->with('success', 'Kit check saved'.($kit->fresh()->status === 'ok' ? ': complete and in date.' : '. Some items still need attention.'));
    }
}
