@extends('layouts.app')
@php($editing = $item->exists)
@section('title', $editing ? 'Edit '.$item->generic_name : 'Add catalogue item')

@section('content')
<x-page-header :title="$editing ? 'Edit catalogue item' : 'Add to the catalogue'" :subtitle="$editing ? $item->full_label : 'Drugs, consumables and equipment the clinic keeps in stock.'" :back="[route('items.index'), 'Stock overview']"/>

<form method="POST" action="{{ $editing ? route('items.update', $item) : route('items.store') }}" class="space-y-6" x-data="{ type: '{{ old('type', $item->type) }}' }">
    @csrf @if($editing) @method('PUT') @endif
    <x-section title="What is it?" icon="package">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::itemTypes()" :value="$item->type" x-model="type" required/>
            <x-field label="Generic name / description" name="generic_name" :value="$item->generic_name" required/>
            <x-field label="Brand name" name="brand_name" :value="$item->brand_name"/>
            <div x-show="type === 'drug'"><x-field label="Form" name="form" type="select" :options="\App\Support\Lists::forms()" :value="$item->form" optionsPlaceholder="Choose…"/></div>
            <x-field label="Strength / size" name="strength" :value="$item->strength" placeholder="500 mg, 120 mg/5 mL, 7.5 cm"/>
            <x-field label="Stock unit" name="unit" :value="$item->unit" required hint="tablet, ml, vial, box, piece…"/>
            <x-field label="Category" name="category" :value="$item->category" list="cats" placeholder="Antibiotic, Dressing…"/>
            <datalist id="cats">@foreach($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
            <x-field label="Shelf location" name="shelf_location" :value="$item->shelf_location" placeholder="Cabinet A, shelf 2"/>
        </div>
    </x-section>

    <x-section title="Stock control" icon="gauge">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field label="Reorder level" name="reorder_level" type="number" step="0.01" min="0" :value="$item->reorder_level ?? 0" required hint="Alert when usable stock falls to this"/>
            <x-field label="Unit cost (₦)" name="unit_cost" type="number" step="0.01" min="0" :value="$item->unit_cost ?? 0"/>
            <div class="sm:col-span-2 grid gap-3 sm:grid-cols-2">
                <x-field label="Track expiry dates" name="track_expiry" type="checkbox" :value="$item->track_expiry" hint="Expired batches are blocked from dispensing"/>
                <x-field label="Active" name="is_active" type="checkbox" :value="$item->is_active ?? true" hint="Inactive items are hidden from prescribing"/>
            </div>
        </div>
    </x-section>

    <div x-show="type === 'drug'">
        <x-section title="Safety data" icon="shield-alert" subtitle="Used for allergy matching and weight-based dose warnings. Leave blank if unsure.">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-field label="Drug class" name="drug_class" :value="$item->drug_class" placeholder="penicillin, nsaid, sulfonamide" hint="Matched against recorded allergies"/>
                <x-field label="Active ingredient per unit (mg)" name="strength_mg" type="number" step="0.001" min="0" :value="$item->strength_mg" hint="e.g. 500 for a 500 mg tablet; 24 per mL for 120 mg/5 mL syrup"/>
                <x-field label="Max single dose (mg/kg)" name="max_single_mg_per_kg" type="number" step="0.01" min="0" :value="$item->max_single_mg_per_kg"/>
                <x-field label="Max daily dose (mg/kg/day)" name="max_daily_mg_per_kg" type="number" step="0.01" min="0" :value="$item->max_daily_mg_per_kg"/>
            </div>
        </x-section>
    </div>

    <div class="flex justify-end gap-3"><x-btn :href="$editing ? route('items.show', $item) : route('items.index')" variant="secondary">Cancel</x-btn><x-btn type="submit" icon="save">{{ $editing ? 'Save changes' : 'Add item' }}</x-btn></div>
</form>
@endsection
