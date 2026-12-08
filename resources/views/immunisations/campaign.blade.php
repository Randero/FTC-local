@extends('layouts.app')
@section('title', $campaign->name)

@section('content')
@php($canManage = auth()->user()->can('immunisations.manage'))
<x-page-header :title="$campaign->name" :subtitle="$campaign->vaccine->name.' · '.$campaign->campaign_date->format('l, d F Y').($campaign->target_group ? ' · '.$campaign->target_group : '')" :back="[route('campaigns.index'), 'All campaigns']">
    <x-badge :tone="\App\Support\Lists::tone($campaign->status)" dot class="!px-3 !py-1 !text-sm">{{ \App\Support\Lists::campaignStatuses()[$campaign->status] }}</x-badge>
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
</x-page-header>

<section class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat icon="syringe" tone="green" label="Vaccinated in this campaign" :value="$done->count()"/>
    <x-stat icon="users" tone="blue" label="Active students" :value="number_format($students)"/>
    <x-stat icon="percent" tone="violet" label="Share of the school" :value="$students ? round($done->count() / $students * 100).'%' : '–'"/>
</section>

<div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
    <div class="space-y-6">
        @if($canManage && $campaign->status !== 'completed' && $campaign->status !== 'cancelled')
        <x-section title="Record who was vaccinated" icon="clipboard-check" subtitle="Choose a class, tick the students vaccinated, then save">
            <form method="GET" class="mb-4 flex items-end gap-3"><div class="w-52"><x-field label="Class" name="class" type="select" :options="$classes" :value="$classId" optionsPlaceholder="Choose a class…"/></div><x-btn type="submit" variant="secondary" icon="list">Show students</x-btn></form>
            @if($classId)
                @if($candidates->isEmpty())<x-alert tone="success">Everyone in this class is already recorded.</x-alert>@else
                <form method="POST" action="{{ route('campaigns.record', $campaign) }}" x-data="{ all: false }">@csrf
                    <div class="mb-3 grid gap-3 sm:grid-cols-3"><x-field label="Date given" name="given_on" type="date" :value="$campaign->campaign_date->lte(today()) ? $campaign->campaign_date->format('Y-m-d') : today()->toDateString()" :max="today()->toDateString()" required/><x-field label="Batch number" name="batch_no"/><x-field label="Site" name="site" value="Left arm"/></div>
                    <div class="max-h-96 overflow-y-auto rounded-xl border border-slate-200">
                        <label class="sticky top-0 z-10 flex cursor-pointer items-center gap-3 border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700"><input type="checkbox" @change="all = $event.target.checked; $el.closest('form').querySelectorAll('input[name=\'patient_ids[]\']').forEach(c => c.checked = all)" class="h-4 w-4 rounded border-slate-300 text-brand-600"> Select all {{ $candidates->count() }}</label>
                        @foreach($candidates as $p)
                            <label class="flex cursor-pointer items-center gap-3 border-b border-slate-100 px-4 py-2 last:border-0 hover:bg-slate-50"><input type="checkbox" name="patient_ids[]" value="{{ $p->id }}" class="h-4 w-4 rounded border-slate-300 text-brand-600"><x-patient-chip :patient="$p" :link="false" class="flex-1"/>@if(($already[$p->id] ?? 0) > 0)<x-badge tone="blue">Has {{ $already[$p->id] }} dose{{ $already[$p->id] > 1 ? 's' : '' }}</x-badge>@endif</label>
                        @endforeach
                    </div>
                    <div class="mt-4 flex justify-end"><x-btn type="submit" icon="check">Save vaccinations</x-btn></div>
                </form>@endif
            @endif
        </x-section>
        @endif

        <x-section title="Vaccinated in this campaign" icon="circle-check" :padded="false">
            @if($done->isEmpty())<x-empty icon="syringe" title="Nobody recorded yet"/>@else
            <div class="mt-3 max-h-[28rem] overflow-y-auto"><table class="tbl tbl-compact"><thead class="sticky top-0"><tr><th>Student</th><th>Class</th><th>Dose</th><th>Batch</th><th>Date</th></tr></thead>
                <tbody>@foreach($done as $i)<tr><td><x-patient-chip :patient="$i->patient" :link="false"/></td><td>{{ $i->patient->class_label }}</td><td>{{ $i->dose_number }}</td><td class="font-mono text-xs">{{ $i->batch_no ?? '–' }}</td><td>{{ $i->given_on->format('d M') }}</td></tr>@endforeach</tbody></table></div>@endif
        </x-section>
    </div>

    @if($canManage)
    <x-section title="Campaign details" icon="pencil">
        <form method="POST" action="{{ route('campaigns.update', $campaign) }}" class="space-y-3">@csrf @method('PUT')
            <x-field label="Name" name="name" :value="$campaign->name" required/>
            <input type="hidden" name="vaccine_id" value="{{ $campaign->vaccine_id }}">
            <x-field label="Date" name="campaign_date" type="date" :value="$campaign->campaign_date->format('Y-m-d')" required/>
            <x-field label="Target group" name="target_group" :value="$campaign->target_group"/>
            <x-field label="Status" name="status" type="select" :options="\App\Support\Lists::campaignStatuses()" :value="$campaign->status"/>
            <x-field label="Notes" name="notes" type="textarea" :rows="2" :value="$campaign->notes"/>
            <x-btn type="submit" icon="save">Save</x-btn>
        </form>
    </x-section>
    @endif
</div>
@endsection
