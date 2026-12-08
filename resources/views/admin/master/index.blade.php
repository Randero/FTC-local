@extends('layouts.app')
@section('title', 'Master lists')

@section('content')
<x-page-header title="Master lists" subtitle="The pick-lists used across the system. Items in use are turned off, never deleted, so history stays intact."/>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach($lists as $key => $l)
        <a href="{{ route('master.list', $key) }}" class="group flex items-center gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$l['icon']" class="h-6 w-6"/></span>
            <span class="min-w-0 flex-1"><span class="block font-semibold text-slate-900 group-hover:text-brand-600">{{ $l['label'] }}</span><span class="text-sm text-slate-500">{{ number_format($l['count']) }} entries</span></span>
            <x-icon name="chevron-right" class="h-5 w-5 text-slate-300"/>
        </a>
    @endforeach
    @can('referrals.manage')<a href="{{ route('hospitals.index') }}" class="group flex items-center gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600"><x-icon name="hospital" class="h-6 w-6"/></span><span class="flex-1"><span class="block font-semibold text-slate-900">Hospitals</span><span class="text-sm text-slate-500">Hospital directory</span></span><x-icon name="chevron-right" class="h-5 w-5 text-slate-300"/></a>@endcan
    @can('pharmacy.suppliers')<a href="{{ route('suppliers.index') }}" class="group flex items-center gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-600"><x-icon name="truck" class="h-6 w-6"/></span><span class="flex-1"><span class="block font-semibold text-slate-900">Suppliers</span><span class="text-sm text-slate-500">Where stock comes from</span></span><x-icon name="chevron-right" class="h-5 w-5 text-slate-300"/></a>@endcan
    @can('pharmacy.catalogue')<a href="{{ route('items.index') }}" class="group flex items-center gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop"><span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600"><x-icon name="pill" class="h-6 w-6"/></span><span class="flex-1"><span class="block font-semibold text-slate-900">Drugs and consumables</span><span class="text-sm text-slate-500">Pharmacy catalogue</span></span><x-icon name="chevron-right" class="h-5 w-5 text-slate-300"/></a>@endcan
</div>
@endsection
