@extends('layouts.app')
@section('title', 'Admission '.$admission->admission_no)

@section('content')
@php
    $active = $admission->isActive();
    $overdue = $dueAt && $dueAt->isPast();
@endphp
<x-page-header :title="$patient->full_name" :subtitle="$admission->admission_no.' · admitted '.$admission->admitted_at->format('D d M Y, H:i').' by '.$admission->admitter?->name" :back="[route('sickbay.index'), 'Bed board']">
    <x-badge :tone="$active ? 'violet' : 'green'" dot class="!px-3 !py-1 !text-sm">{{ $active ? 'In sick bay' : 'Discharged' }}</x-badge>
    @if($active)<x-btn variant="secondary" icon="arrow-left-right" @click="$dispatch('open-modal', 'move-bed')">Move bed</x-btn>@endif
    <x-btn :href="route('patients.show', $patient)" variant="secondary" icon="user-round">Patient record</x-btn>
</x-page-header>

<section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="bed-double" tone="violet" label="Bed" :value="$admission->bed ? $admission->bed->label : '–'" :hint="$admission->bed?->ward?->name ?? 'No bed assigned'"/>
    <x-stat icon="hourglass" :tone="$admission->isLongStay() ? 'amber' : 'blue'" label="Length of stay" :value="$admission->lengthLabel()" :hint="$admission->isLongStay() ? 'Longer than the alert limit' : null"/>
    <x-stat icon="alarm-clock" :tone="$overdue ? 'red' : 'teal'" label="Next observation" :value="$active ? $dueAt?->format('H:i') : '–'" :hint="$overdue ? 'Overdue' : 'Every '.($admission->obs_interval_minutes / 60).' h'" :pulse="$overdue"/>
    <x-stat icon="droplets" tone="blue" label="Fluids in, last 24 h" :value="$fluidIn.' mL'"/>
</section>

<div class="grid gap-6 xl:grid-cols-[1.7fr_1fr]">
    <div class="min-w-0 space-y-6">
        <x-section title="Reason for admission" icon="clipboard-list"><p class="text-sm text-slate-700">{{ $admission->reason }}</p>@if($admission->visit_id)<a href="{{ route('visits.show', $admission->visit_id) }}" class="link mt-2 inline-block text-sm">Open the clinic visit</a>@endif</x-section>

        @if($active)
        <x-section title="Record an observation" icon="clipboard-pen">
            <form method="POST" action="{{ route('sickbay.observe', $admission) }}" x-data="vitalsForm({ ranges: @js($ranges) })">
                @csrf
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                    @include('visits._vital-input', ['param' => 'temperature_c', 'label' => 'Temp', 'unit' => '°C', 'step' => '0.1'])
                    @include('visits._vital-input', ['param' => 'systolic', 'label' => 'BP sys', 'unit' => 'mmHg'])
                    @include('visits._vital-input', ['param' => 'diastolic', 'label' => 'BP dia', 'unit' => 'mmHg'])
                    @include('visits._vital-input', ['param' => 'pulse', 'label' => 'Pulse', 'unit' => 'bpm'])
                    @include('visits._vital-input', ['param' => 'resp_rate', 'label' => 'Resp', 'unit' => '/min'])
                    @include('visits._vital-input', ['param' => 'spo2', 'label' => 'SpO₂', 'unit' => '%'])
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-4">
                    @include('visits._vital-input', ['param' => 'glucose_mgdl', 'label' => 'Glucose', 'unit' => 'mg/dL', 'step' => '0.1'])
                    @include('visits._vital-input', ['param' => 'pain_score', 'label' => 'Pain', 'unit' => '0–10'])
                    <x-field label="Meal" name="meal" type="select" :options="\App\Support\Lists::meals()" optionsPlaceholder="–"/>
                    <x-field label="Fluid in (mL)" name="fluid_intake_ml" type="number" min="0"/>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-4"><x-field label="Urine out (mL)" name="urine_output_ml" type="number" min="0"/><x-field class="sm:col-span-3" label="Nurse's note" name="notes" type="textarea" :rows="2" placeholder="How the student looks and feels, what was done"/></div>
                <div class="mt-4 flex justify-end"><x-btn type="submit" icon="save">Save observation</x-btn></div>
            </form>
        </x-section>
        @endif

        <x-section title="Observation chart" icon="activity">
            @if($vitals->count() < 2)<x-empty icon="activity" title="Not enough readings for a chart yet"/>@else<div x-data="trendChart(@js($trend))" class="relative h-72"><canvas x-ref="canvas"></canvas></div>@endif
        </x-section>

        <x-section title="Observations log" icon="list" :padded="false">
            <div class="mt-3 overflow-x-auto"><table class="tbl tbl-compact">
                <thead><tr><th>Time</th><th>Temp</th><th>BP</th><th>Pulse</th><th>Resp</th><th>SpO₂</th><th>Pain</th><th>Meal</th><th>Fluid</th><th>Note</th><th>By</th></tr></thead>
                <tbody>
                @forelse($admission->observations as $o)
                    @php($v = $o->vital)
                    <tr><td class="whitespace-nowrap">{{ $o->observed_at->format('d M H:i') }}</td>
                        <td class="{{ $v?->isFlagged('temperature_c') ? 'font-semibold text-red-600' : '' }}">{{ $v?->temperature_c ?? '–' }}</td><td class="{{ $v?->isFlagged('systolic') ? 'font-semibold text-red-600' : '' }}">{{ $v?->bloodPressure() ?? '–' }}</td>
                        <td class="{{ $v?->isFlagged('pulse') ? 'font-semibold text-red-600' : '' }}">{{ $v?->pulse ?? '–' }}</td><td>{{ $v?->resp_rate ?? '–' }}</td><td class="{{ $v?->isFlagged('spo2') ? 'font-semibold text-red-600' : '' }}">{{ $v?->spo2 ?? '–' }}</td><td>{{ $v?->pain_score ?? '–' }}</td>
                        <td>{{ $o->meal ? ucfirst($o->meal) : '–' }}</td><td>{{ $o->fluid_intake_ml ?? '–' }}</td><td class="max-w-[14rem] truncate text-slate-600">{{ $o->notes }}</td><td class="text-xs text-slate-500">{{ $o->recorder?->name }}</td></tr>
                @empty
                    <tr><td colspan="11"><x-empty icon="clipboard" title="No observations recorded yet"/></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </x-section>
    </div>

    <aside class="min-w-0 space-y-6 xl:sticky xl:top-24 xl:self-start">
        @if($active)
        <x-section title="Discharge" icon="door-open">
            <form method="POST" action="{{ route('sickbay.discharge', $admission) }}" class="space-y-3" data-confirm="Discharge {{ $patient->first_name }} from the sick bay?" data-confirm-label="Discharge" data-confirm-tone="primary">@csrf
                <x-field label="Outcome" name="discharge_outcome" type="select" :options="\App\Support\Lists::dischargeOutcomes()" required optionsPlaceholder="Choose…"/>
                <x-field label="Discharge summary" name="discharge_summary" type="textarea" :rows="4" required placeholder="Condition on discharge, treatment given, advice to the student or parent"/>
                <x-btn type="submit" icon="log-out" class="w-full">Discharge</x-btn>
            </form>
        </x-section>
        @else
        <x-section title="Discharged" icon="circle-check">
            <p class="text-sm font-semibold text-slate-800">{{ \App\Support\Lists::dischargeOutcomes()[$admission->discharge_outcome] ?? 'Discharged' }}</p>
            <p class="text-xs text-slate-500">{{ $admission->discharged_at->format('d M Y, H:i') }} by {{ $admission->discharger?->name }} · stayed {{ $admission->lengthLabel() }}</p>
            <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $admission->discharge_summary }}</p>
        </x-section>
        @endif

        <x-section title="Medication" icon="pill">
            @forelse($admission->schedules as $s)<div class="mb-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-sm"><b class="text-slate-800">{{ $s->drug_name }}</b><span class="block text-xs text-slate-500">{{ $s->dose }} · {{ implode(', ', $s->times) }}</span></div>@empty<p class="text-sm text-slate-500">No scheduled medication.</p>@endforelse
            @if($doses->isNotEmpty())
                <p class="mb-1 mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Doses</p>
                @foreach($doses->take(8) as $d)<div class="flex items-center justify-between py-0.5 text-xs"><span class="text-slate-600">{{ $d->scheduled_at->format('d M H:i') }} · {{ $d->schedule->drug_name }}</span><x-badge :tone="\App\Support\Lists::tone($d->status)">{{ ucfirst($d->status) }}</x-badge></div>@endforeach
            @endif
            @can('medication.administer')<x-btn :href="route('medication.round', ['patient' => $patient->id])" variant="soft" size="sm" icon="calendar-plus" class="mt-3 w-full">Schedule medication</x-btn>@endcan
        </x-section>

        <x-section title="Guardian" icon="phone">
            @foreach($patient->guardians->take(2) as $g)<div class="mb-1.5 flex items-center justify-between text-sm"><span><b class="text-slate-800">{{ $g->name }}</b><span class="block text-xs text-slate-500">{{ $g->relationship }}</span></span>@if($g->phone)<a href="tel:{{ $g->dialNumber() }}" class="link">{{ $g->phone }}</a>@endif</div>@endforeach
        </x-section>
    </aside>
</div>

@if($active)
<x-modal name="move-bed" title="Move to another bed" icon="arrow-left-right">
    <form method="POST" action="{{ route('sickbay.move', $admission) }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="move-bed">
        <x-field label="New bed" name="bed_id" type="select" :options="$freeBeds->mapWithKeys(fn ($b) => [$b->id => $b->ward->name.' · '.$b->label])->all()" optionsPlaceholder="Choose a free bed…" required/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Move</x-btn></div>
    </form>
</x-modal>
@endif
@endsection
