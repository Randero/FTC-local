@extends('layouts.app')
@section('title', 'Hospital directory')

@section('content')
@php($canEdit = auth()->user()->can('referrals.manage'))
<x-page-header title="Hospital directory" subtitle="Nearby hospitals, clinics, specialists and laboratories with contact details.">
    @if($canEdit)<x-btn icon="plus" @click="$dispatch('open-modal', 'add-hospital')">Add to directory</x-btn>@endif
</x-page-header>

<div x-data="{ h: {} }">
    @if($hospitals->isEmpty())
        <x-card><x-empty icon="hospital" title="The directory is empty"/></x-card>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($hospitals as $h)
                <x-card class="{{ $h->is_active ? '' : 'opacity-60' }}">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><x-icon :name="['hospital' => 'hospital', 'clinic' => 'house-plus', 'specialist' => 'stethoscope', 'laboratory' => 'flask-conical'][$h->type] ?? 'hospital'" class="h-5 w-5"/></span>
                        <div class="min-w-0 flex-1"><p class="font-semibold text-slate-900">{{ $h->name }}</p><p class="text-xs text-slate-500">{{ \App\Support\Lists::hospitalTypes()[$h->type] }}@if($h->distance_km) · {{ $h->distance_km }} km away @endif</p></div>
                        @if($canEdit)<button type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-brand-600" aria-label="Edit" @click="h = @js($h->only(['id', 'name', 'type', 'specialties', 'address', 'phone', 'alt_phone', 'email', 'contact_person', 'distance_km', 'is_active'])); $dispatch('open-modal', 'edit-hospital')"><x-icon name="pencil" class="h-4 w-4"/></button>@endif
                    </div>
                    @if($h->specialties)<p class="mt-3 text-sm text-slate-600">{{ $h->specialties }}</p>@endif
                    <dl class="mt-3 space-y-1.5 text-sm">
                        @if($h->address)<div class="flex gap-2"><x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"/><span class="text-slate-600">{{ $h->address }}</span></div>@endif
                        @if($h->phone)<div class="flex gap-2"><x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"/><a href="tel:{{ $h->phone }}" class="link">{{ $h->phone }}</a>@if($h->alt_phone)<span class="text-slate-300">·</span><a href="tel:{{ $h->alt_phone }}" class="link">{{ $h->alt_phone }}</a>@endif</div>@endif
                        @if($h->contact_person)<div class="flex gap-2"><x-icon name="user-round" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"/><span class="text-slate-600">{{ $h->contact_person }}</span></div>@endif
                    </dl>
                    <p class="mt-3 border-t border-slate-100 pt-2 text-xs text-slate-400">{{ $h->referrals_count }} referral{{ $h->referrals_count == 1 ? '' : 's' }} so far</p>
                </x-card>
            @endforeach
        </div>
    @endif

    @if($canEdit)
    @foreach([['add-hospital', 'Add to the directory', 'n', route('hospitals.store'), false], ['edit-hospital', 'Edit directory entry', 'h', null, true]] as [$modal, $title, $m, $action, $edit])
    <x-modal :name="$modal" :title="$title" icon="hospital" wide>
        <form method="POST" action="{{ $action ?? url('hospitals') }}" @if($edit) :action="'{{ url('hospitals') }}/' + h.id" @endif class="space-y-4" @if(! $edit) x-data="{ n: { type: 'hospital' } }" @endif>
            @csrf @if($edit) @method('PUT') @endif <input type="hidden" name="_modal" value="{{ $modal }}">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field class="sm:col-span-2" label="Name" name="name" required x-model="{{ $m }}.name"/>
                <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::hospitalTypes()" required x-model="{{ $m }}.type"/>
                <x-field label="Distance (km)" name="distance_km" type="number" step="0.1" min="0" x-model="{{ $m }}.distance_km"/>
                <x-field class="sm:col-span-2" label="Specialities / services" name="specialties" x-model="{{ $m }}.specialties" placeholder="Emergency, paediatrics, surgery…"/>
                <x-field class="sm:col-span-2" label="Address" name="address" x-model="{{ $m }}.address"/>
                <x-field label="Phone" name="phone" type="tel" x-model="{{ $m }}.phone"/><x-field label="Alternative phone" name="alt_phone" type="tel" x-model="{{ $m }}.alt_phone"/>
                <x-field label="Email" name="email" type="email" x-model="{{ $m }}.email"/><x-field label="Contact person" name="contact_person" x-model="{{ $m }}.contact_person"/>
                @if($edit)<x-field class="sm:col-span-2" label="Active (shown when referring)" name="is_active" type="checkbox" x-bind:checked="h.is_active"/>@endif
            </div>
            <div class="flex justify-between gap-2">
                @if($edit)<button type="submit" form="del-hospital" class="rounded-xl px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Remove</button>@else<span></span>@endif
                <div class="flex gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
            </div>
        </form>
    </x-modal>
    @endforeach
    <form id="del-hospital" method="POST" :action="'{{ url('hospitals') }}/' + h.id" data-confirm="Remove this entry from the directory?" data-confirm-label="Remove" class="hidden">@csrf @method('DELETE')</form>
    @endif
</div>
@endsection
