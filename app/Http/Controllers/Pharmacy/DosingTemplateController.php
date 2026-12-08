<?php

namespace App\Http\Controllers\Pharmacy;

use App\Http\Controllers\Controller;
use App\Models\DosingTemplate;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Standard dosing templates, e.g. a malaria ACT course by weight band. They pre-fill the prescribing screen. */
class DosingTemplateController extends Controller
{
    public function index(): View
    {
        return view('pharmacy.dosing', [
            'templates' => DosingTemplate::query()->with('item')->orderBy('condition_name')->orderBy('weight_min_kg')->get(),
            'items' => Item::query()->active()->where('type', 'drug')->orderBy('generic_name')->get()->mapWithKeys(fn ($i) => [$i->id => $i->full_label])->all(),
        ]);
    }

    protected function rules(Request $request): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'condition_name' => ['nullable', 'string', 'max:150'],
            'item_id' => ['required', Rule::exists('items', 'id')->where('school_id', $request->user()->school_id)],
            'weight_min_kg' => ['nullable', 'numeric', 'min:0'],
            'weight_max_kg' => ['nullable', 'numeric', 'gte:weight_min_kg'],
            'dose_qty' => ['required', 'numeric', 'gt:0'],
            'frequency' => ['required', Rule::in(array_keys(config('clinic.frequencies')))],
            'route' => ['required', 'string', 'max:20'],
            'duration_days' => ['required', 'integer', 'between:1,60'],
            'instructions' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules($request));
        DosingTemplate::create($data + ['doses_per_day' => config('clinic.frequencies')[$data['frequency']]['per_day'], 'is_active' => true]);

        return back()->with('success', 'Dosing template added.');
    }

    public function update(Request $request, DosingTemplate $template): RedirectResponse
    {
        $data = $request->validate($this->rules($request));
        $template->update($data + ['doses_per_day' => config('clinic.frequencies')[$data['frequency']]['per_day'], 'is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Dosing template updated.');
    }

    public function destroy(DosingTemplate $template): RedirectResponse
    {
        $template->delete();

        return back()->with('success', 'Dosing template removed.');
    }
}
