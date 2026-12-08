@extends('layouts.app')
@section('title', 'Emergency protocols')

@section('content')
<x-page-header title="Emergency protocols" subtitle="Quick reference for the seven emergencies most likely to happen at school. Open one, follow the steps, then record what was done.">
    @can('emergencies.manage')<x-btn :href="route('emergencies.create')" icon="siren" variant="danger">Record an emergency</x-btn>@endcan
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($protocols as $p)
        <a href="{{ route('protocols.show', $p) }}" class="group flex flex-col rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <span class="mb-4 flex h-12 w-12 items-center justify-center rounded-2xl bg-red-50 text-red-600"><x-icon :name="$p->icon ?? 'siren'" class="h-6 w-6"/></span>
            <h3 class="font-display text-lg font-bold text-slate-900 group-hover:text-brand-600">{{ $p->title }}</h3>
            <p class="mt-1 flex-1 text-sm text-slate-500">{{ $p->summary }}</p>
            <p class="mt-4 flex items-center gap-1.5 text-sm font-semibold text-brand-600">{{ count($p->steps) }} steps <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-1"/></p>
        </a>
    @endforeach
</div>

<x-alert tone="warning" title="For guidance only" class="mt-6">These protocols summarise standard first aid. They do not replace clinical judgement or the instructions of the school doctor. Call the ambulance early when in doubt.</x-alert>
@endsection
