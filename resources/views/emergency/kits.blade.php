@extends('layouts.app')
@section('title', 'First-aid kits')

@section('content')
<x-page-header title="First-aid kits" subtitle="Boxes in hostels, the sports field and labs. Check contents and expiry dates, and record every restock.">
    <x-btn icon="plus" @click="$dispatch('open-modal', 'add-kit')">Add a kit</x-btn>
</x-page-header>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($kits as $k)
        @php($short = $k->shortages())
        @php($exp = $k->expiring())
        @php($stale = ! $k->last_checked_on || $k->last_checked_on->lt(today()->subDays(30)))
        <a href="{{ route('kits.show', $k) }}" class="group block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <div class="flex items-start gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $short || $exp ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}"><x-icon name="briefcase-medical" class="h-5 w-5"/></span>
                <div class="min-w-0 flex-1"><p class="font-semibold text-slate-900 group-hover:text-brand-600">{{ $k->name }}</p><p class="truncate text-xs text-slate-500">{{ $k->location }}</p></div>
                <x-badge :tone="$short || $exp ? 'amber' : 'green'" dot>{{ $short || $exp ? 'Needs attention' : 'Complete' }}</x-badge></div>
            <dl class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                <div class="rounded-xl bg-slate-50 py-2"><dt class="text-slate-400">Items</dt><dd class="text-base font-bold text-slate-800">{{ $k->items->count() }}</dd></div>
                <div class="rounded-xl py-2 {{ $short ? 'bg-amber-50' : 'bg-slate-50' }}"><dt class="text-slate-400">Short</dt><dd class="text-base font-bold {{ $short ? 'text-amber-700' : 'text-slate-800' }}">{{ $short }}</dd></div>
                <div class="rounded-xl py-2 {{ $exp ? 'bg-red-50' : 'bg-slate-50' }}"><dt class="text-slate-400">Expiring</dt><dd class="text-base font-bold {{ $exp ? 'text-red-700' : 'text-slate-800' }}">{{ $exp }}</dd></div>
            </dl>
            <p class="mt-3 text-xs {{ $stale ? 'font-semibold text-amber-600' : 'text-slate-500' }}">{{ $k->last_checked_on ? 'Checked '.$k->last_checked_on->diffForHumans() : 'Never checked' }} · {{ $k->custodian ?? 'No custodian' }}</p>
        </a>
    @empty
        <x-card class="md:col-span-2 xl:col-span-3"><x-empty icon="briefcase-medical" title="No first-aid kits yet"/></x-card>
    @endforelse
</div>

<x-modal name="add-kit" title="Add a first-aid kit" icon="briefcase-medical">
    <form method="POST" action="{{ route('kits.store') }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="add-kit">
        <x-field label="Name" name="name" required placeholder="Chemistry lab kit"/><x-field label="Where it is kept" name="location" required/><x-field label="Person responsible" name="custodian"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Add kit</x-btn></div>
    </form>
</x-modal>
@endsection
