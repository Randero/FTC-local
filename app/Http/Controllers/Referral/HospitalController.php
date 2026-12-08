<?php

namespace App\Http\Controllers\Referral;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Support\Lists;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Directory of nearby hospitals, clinics, specialists and laboratories. */
class HospitalController extends Controller
{
    public function index(Request $request): View
    {
        $hospitals = Hospital::query()->withCount('referrals')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->query('q').'%')->orWhere('specialties', 'like', '%'.$request->query('q').'%')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->query('type')))
            ->orderBy('distance_km')->orderBy('name')->get();

        return view('referrals.hospitals', ['hospitals' => $hospitals]);
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(Lists::hospitalTypes()))],
            'specialties' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'alt_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        Hospital::create($request->validate($this->rules()) + ['is_active' => true]);

        return back()->with('success', 'Added to the directory.');
    }

    public function update(Request $request, Hospital $hospital): RedirectResponse
    {
        $hospital->update($request->validate($this->rules()) + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Directory entry updated.');
    }

    public function destroy(Hospital $hospital): RedirectResponse
    {
        if ($hospital->referrals()->exists()) {
            $hospital->update(['is_active' => false]);

            return back()->with('success', 'This hospital has referrals on record, so it was hidden instead of deleted.');
        }
        $hospital->delete();

        return back()->with('success', 'Removed from the directory.');
    }
}
