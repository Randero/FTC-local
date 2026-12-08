@extends('layouts.app')
@section('title', $d['label'])

@section('content')
@php
    $fields = collect($d['fields']);
    $display = function ($row, $col) use ($options) {
        $v = $row->{$col} ?? null;
        return match (true) {
            $col === 'next' => $row->nextClass?->name ?? '–',
            $col === 'session' => $row->session?->name ?? '–',
            $col === 'colour' => $v ? '<span class="inline-flex items-center gap-2"><span class="h-4 w-4 rounded-full ring-1 ring-black/10" style="background:'.e($v).'"></span>'.e($v).'</span>' : '–',
            is_bool($v) => $v ? '<span class="text-emerald-600">Yes</span>' : '<span class="text-slate-400">No</span>',
            $v instanceof \Carbon\CarbonInterface => e($v->format('d M Y')),
            $col === 'gender' => e(ucfirst((string) $v)),
            default => e($v ?? '–'),
        };
    };
    $rowData = fn ($row) => $fields->mapWithKeys(fn ($f) => [$f['name'] => $f['type'] === 'checkbox' ? (bool) $row->{$f['name']} : ($row->{$f['name']} instanceof \Carbon\CarbonInterface ? $row->{$f['name']}->format('Y-m-d') : $row->{$f['name']})])->put('id', $row->id)->all();
@endphp
<x-page-header :title="$d['label']" subtitle="Add, edit or turn off entries." :back="[route('master.index'), 'All master lists']">
    @if(in_array($d['key'], ['arms', 'houses', 'hostels']))<x-btn variant="secondary" icon="list-plus" @click="$dispatch('open-modal', 'add-many')">Add several at once</x-btn>@endif
    <x-btn icon="plus" @click="$dispatch('open-modal', 'add-row')">Add</x-btn>
</x-page-header>

<div class="mb-4 flex flex-wrap gap-1.5 text-sm">
    @foreach($lists as $k => $l)<a href="{{ route('master.list', $k) }}" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-medium transition {{ $k === $d['key'] ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}"><x-icon :name="$l['icon']" class="h-3.5 w-3.5"/>{{ $l['label'] }}</a>@endforeach
</div>
@if(! empty($d['hint']))<x-alert tone="info" class="mb-4">{{ $d['hint'] }}</x-alert>@endif

<x-card :padded="false" x-data="{ r: {} }">
    @if(! empty($d['searchable']))
        <form method="GET" class="border-b border-slate-100 p-4"><div class="relative max-w-md"><x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Search…" class="input !pl-10"></div></form>
    @endif
    @if($rows->isEmpty())
        <x-empty icon="list" title="Nothing here yet"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr>@foreach($d['columns'] as $c => $label)<th>{{ $label }}</th>@endforeach<th></th></tr></thead>
            <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($d['columns'] as $c => $label)<td class="{{ $loop->first ? 'font-semibold text-slate-800' : '' }}">{!! $display($row, $c) !!}</td>@endforeach
                    <td class="text-right"><div class="flex justify-end gap-1.5">
                        <button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-600" aria-label="Edit" @click="r = @js($rowData($row)); $dispatch('open-modal', 'edit-row')"><x-icon name="pencil" class="h-4 w-4"/></button>
                        <form method="POST" action="{{ route('master.destroy', [$d['key'], $row->id]) }}" data-confirm="Remove “{{ $row->name ?? 'this entry' }}”? If it is already used it will be turned off instead." data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $rows->links() }}
    @endif

    @foreach([['add-row', 'Add to '.$d['label'], 'n', route('master.store', $d['key'])], ['edit-row', 'Edit', 'r', null]] as [$modal, $title, $m, $action])
    <x-modal :name="$modal" :title="$title" :icon="$d['icon']">
        <form method="POST" action="{{ $action ?? url('admin/master/'.$d['key']) }}" @if($m === 'r') :action="'{{ url('admin/master/'.$d['key']) }}/' + r.id" @endif class="space-y-4"
              @if($m === 'n') x-data="{ n: @js($fields->mapWithKeys(fn ($f) => [$f['name'] => $f['type'] === 'checkbox' ? ($f['default'] ?? false) : ('')])->all()) }" @endif>
            @csrf @if($m === 'r') @method('PUT') @endif <input type="hidden" name="_modal" value="{{ $modal }}">
            @foreach($fields as $f)
                @if($f['type'] === 'checkbox')
                    <x-field :label="$f['label']" :name="$f['name']" type="checkbox" x-bind:checked="{{ $m }}.{{ $f['name'] }}"/>
                @elseif($f['type'] === 'select')
                    <x-field :label="$f['label']" :name="$f['name']" type="select" :options="$options[$f['options']]" optionsPlaceholder="–" x-model="{{ $m }}.{{ $f['name'] }}"/>
                @elseif($f['type'] === 'color')
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">{{ $f['label'] }} <span class="font-normal text-slate-400">(optional)</span></label>
                        <input type="hidden" name="{{ $f['name'] }}" :value="{{ $m }}.{{ $f['name'] }} || ''">
                        <div class="flex items-center gap-3">
                            <input type="color" x-model="{{ $m }}.{{ $f['name'] }}" x-show="{{ $m }}.{{ $f['name'] }}" class="h-10 w-20 cursor-pointer rounded-lg border border-slate-200 bg-white p-1">
                            <span x-show="! {{ $m }}.{{ $f['name'] }}" class="text-sm text-slate-500">No colour. The name alone identifies it.</span>
                            <button type="button" x-show="! {{ $m }}.{{ $f['name'] }}" @click="{{ $m }}.{{ $f['name'] }} = '#2a78d6'" class="text-sm font-semibold text-brand-600 hover:underline">Choose a colour</button>
                            <button type="button" x-show="{{ $m }}.{{ $f['name'] }}" @click="{{ $m }}.{{ $f['name'] }} = ''" class="text-sm font-semibold text-slate-500 hover:underline">No colour</button>
                        </div>
                    </div>
                @else
                    <x-field :label="$f['label']" :name="$f['name']" :type="$f['type']" x-model="{{ $m }}.{{ $f['name'] }}" :required="in_array('required', $f['rules'])"/>
                @endif
            @endforeach
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
        </form>
    </x-modal>
    @endforeach

    @if(in_array($d['key'], ['arms', 'houses', 'hostels']))
    <x-modal name="add-many" title="Add several to {{ $d['label'] }}" :icon="$d['icon']">
        <form method="POST" action="{{ route('master.bulk', $d['key']) }}" class="space-y-4">
            @csrf
            <x-field label="One name per line, or separated by commas" name="names" type="textarea" :rows="6" placeholder="{{ $d['key'] === 'arms' ? 'E, F, G, H' : ($d['key'] === 'houses' ? 'Sokoto House&#10;Kano House&#10;Zaria House' : 'Boys Hostel C&#10;Girls Hostel C') }}" required hint="Names that already exist are skipped. You can add a colour or edit details afterwards."/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="plus">Add them</x-btn></div>
        </form>
    </x-modal>
    @endif
</x-card>
@endsection
