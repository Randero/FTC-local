@extends('layouts.app')
@section('title', 'Dosing templates')

@section('content')
@php($freq = collect(config('clinic.frequencies'))->map(fn ($f) => $f['label'])->all())
<x-page-header title="Dosing templates" subtitle="Standard courses (for example the malaria ACT course by weight band). They pre-fill the prescribing screen. Have the school doctor approve these before use.">
    <x-btn icon="plus" @click="$dispatch('open-modal', 'add-template')">Add template</x-btn>
</x-page-header>

<x-card :padded="false" x-data="{ t: {}, n: { route: 'oral', duration_days: 3, frequency: 'BD' } }">
    @if($templates->isEmpty())
        <x-empty icon="pill" title="No templates yet"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Template</th><th>For</th><th>Drug</th><th>Weight</th><th>Dose</th><th>Course</th><th></th></tr></thead>
            <tbody>
            @foreach($templates as $t)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $t->name }}</td><td class="text-slate-600">{{ $t->condition_name ?? '–' }}</td><td>{{ $t->item->display_name }}</td>
                    <td class="tabular-nums">{{ $t->weight_min_kg !== null ? $t->weight_min_kg.' – '.($t->weight_max_kg ?? '+').' kg' : 'Any' }}</td>
                    <td class="tabular-nums">{{ rtrim(rtrim(number_format($t->dose_qty, 2), '0'), '.') }} {{ $t->item->unit }} · {{ $t->frequency }}</td><td>{{ $t->duration_days }} days · {{ $t->route }}</td>
                    <td class="text-right"><div class="flex justify-end gap-1.5">
                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-600" aria-label="Edit" @click="t = @js($t->only(['id', 'name', 'condition_name', 'item_id', 'weight_min_kg', 'weight_max_kg', 'dose_qty', 'frequency', 'route', 'duration_days', 'instructions'])); $dispatch('open-modal', 'edit-template')"><x-icon name="pencil" class="h-4 w-4"/></button>
                        <form method="POST" action="{{ route('dosing.destroy', $t) }}" data-confirm="Remove this template?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif

    @foreach([['add-template', 'Add a dosing template', 'n'], ['edit-template', 'Edit template', 't']] as [$modal, $title, $m])
    <x-modal :name="$modal" :title="$title" icon="pill" wide>
        <form method="POST" action="{{ $m === 't' ? url('pharmacy/dosing') : route('dosing.store') }}" @if($m === 't') :action="'{{ url('pharmacy/dosing') }}/' + t.id" @endif class="space-y-4">
            @csrf @if($m === 't') @method('PUT') @endif <input type="hidden" name="_modal" value="{{ $modal }}">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field label="Template name" name="name" required x-model="{{ $m }}.name" placeholder="Malaria ACT course: 15–24 kg"/>
                <x-field label="Used for" name="condition_name" x-model="{{ $m }}.condition_name" placeholder="Uncomplicated malaria"/>
                <x-field class="sm:col-span-2" label="Drug" name="item_id" type="select" :options="$items" optionsPlaceholder="Choose…" required x-model="{{ $m }}.item_id"/>
                <x-field label="Weight from (kg)" name="weight_min_kg" type="number" step="0.1" min="0" x-model="{{ $m }}.weight_min_kg"/>
                <x-field label="Weight to (kg)" name="weight_max_kg" type="number" step="0.1" min="0" x-model="{{ $m }}.weight_max_kg"/>
                <x-field label="Units per dose" name="dose_qty" type="number" step="0.01" min="0.01" required x-model="{{ $m }}.dose_qty" hint="Tablets, ml, vials per dose"/>
                <x-field label="Frequency" name="frequency" type="select" :options="$freq" required x-model="{{ $m }}.frequency"/>
                <x-field label="Route" name="route" type="select" :options="\App\Support\Lists::routes()" required x-model="{{ $m }}.route"/>
                <x-field label="Days" name="duration_days" type="number" min="1" max="60" required x-model="{{ $m }}.duration_days"/>
                <x-field class="sm:col-span-2" label="Instructions" name="instructions" x-model="{{ $m }}.instructions"/>
            </div>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save template</x-btn></div>
        </form>
    </x-modal>
    @endforeach
</x-card>
@endsection
