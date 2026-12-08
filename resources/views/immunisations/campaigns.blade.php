@extends('layouts.app')
@section('title', 'Vaccination campaigns')

@section('content')
<x-page-header title="Vaccination campaigns" subtitle="School-wide vaccination drives, with who was vaccinated on the day.">
    @can('immunisations.manage')<x-btn icon="plus" @click="$dispatch('open-modal', 'add-campaign')">Plan a campaign</x-btn>@endcan
</x-page-header>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @forelse($campaigns as $c)
        <a href="{{ route('campaigns.show', $c) }}" class="group block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <div class="flex items-start justify-between gap-2"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="syringe" class="h-5 w-5"/></span><x-badge :tone="\App\Support\Lists::tone($c->status)" dot>{{ \App\Support\Lists::campaignStatuses()[$c->status] }}</x-badge></div>
            <p class="mt-3 font-semibold text-slate-900 group-hover:text-brand-600">{{ $c->name }}</p><p class="text-sm text-slate-500">{{ $c->vaccine->name }} · {{ $c->campaign_date->format('d M Y') }}</p>
            <p class="mt-3 border-t border-slate-100 pt-3 text-sm"><b class="text-lg tabular-nums text-slate-900">{{ $c->immunisations_count }}</b> <span class="text-slate-500">students vaccinated{{ $c->target_group ? ' · '.$c->target_group : '' }}</span></p>
        </a>
    @empty
        <x-card class="md:col-span-2 xl:col-span-3"><x-empty icon="syringe" title="No campaigns yet"/></x-card>
    @endforelse
</div>

@can('immunisations.manage')
<x-modal name="add-campaign" title="Plan a vaccination campaign" icon="syringe">
    <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="add-campaign">
        <x-field label="Name" name="name" required placeholder="HPV vaccination, JSS1 girls"/>
        <x-field label="Vaccine" name="vaccine_id" type="select" :options="$vaccines" optionsPlaceholder="Choose…" required/>
        <div class="grid grid-cols-2 gap-4"><x-field label="Date" name="campaign_date" type="date" :value="today()->toDateString()" required/><x-field label="Target group" name="target_group" placeholder="JSS1, all girls…"/></div>
        <x-field label="Notes" name="notes" type="textarea" :rows="2"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Create campaign</x-btn></div>
    </form>
</x-modal>
@endcan
@endsection
