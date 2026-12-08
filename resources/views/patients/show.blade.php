@extends('layouts.app')
@section('title', $patient->full_name)
@section('crumb', 'Patient record')

@section('content')
@php
    $tabs = collect([
        'overview' => ['Overview', 'layout-list', true],
        'medical' => ['Medical profile', 'heart-pulse', $medical],
        'guardians' => ['Guardians and consent', 'users-round', true],
        'history' => ['History', 'history', $medical],
        'vitals' => ['Vital signs', 'activity', $medical],
        'immunisations' => ['Immunisations', 'syringe', $medical],
        'lab' => ['Laboratory', 'flask-conical', $medical && auth()->user()->can('lab.view')],
        'documents' => ['Documents', 'folder-open', $medical],
    ])->filter(fn ($t) => $t[2]);
    $active = $tabs->has($tab) ? $tab : 'overview';
@endphp

{{-- ---------------------------------------------------------------- header --}}
<x-card class="mb-6">
    <div class="flex flex-wrap items-start gap-5">
        <div class="relative">
            <x-avatar :patient="$patient" size="h-20 w-20" text="text-2xl"/>
            @can('patients.update')
                <form method="POST" action="{{ route('patients.photo', $patient) }}" enctype="multipart/form-data" class="no-print">
                    @csrf
                    <label class="absolute -bottom-1 -right-1 flex h-7 w-7 cursor-pointer items-center justify-center rounded-full bg-brand-600 text-white shadow-brand hover:bg-brand-700" title="Change photo">
                        <x-icon name="camera" class="h-3.5 w-3.5"/><input type="file" name="photo" accept="image/*" class="sr-only" onchange="this.form.submit()">
                    </label>
                </form>
            @endcan
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900">{{ $patient->full_name }}</h2>
                @if($patient->status !== 'active')<x-badge tone="amber">{{ ucfirst($patient->status) }}</x-badge>@endif
                @if($medical && ($frequent ?? false))<x-badge tone="amber" dot title="Visits this term">Frequent visitor · {{ $termVisits }} visits this term</x-badge>@endif
                @if($medical && ($openVisit ?? null))<x-badge tone="blue" dot>In clinic now</x-badge>@endif
            </div>
            <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
                <span class="font-mono text-xs font-semibold text-slate-600">{{ $patient->clinic_no }}</span>
                <span>{{ $patient->class_label }}</span>
                <span>{{ ucfirst($patient->gender ?? '') }} · {{ $patient->age_label }}</span>
                @if($patient->admission_no)<span>Adm. {{ $patient->admission_no }}</span>@endif
                <span>{{ ucfirst($patient->residence) }}@if($patient->hostel) · {{ $patient->hostel->name }}@endif</span>
                @if($patient->house)<span>{{ $patient->house->name }}</span>@endif
            </p>
        </div>
        <div class="no-print flex flex-wrap items-center gap-2">
            @if($patient->status === 'active')
                @if($medical && ($openVisit ?? null))
                    <x-btn :href="route('visits.show', $openVisit)" icon="stethoscope">Open current visit</x-btn>
                @else
                    @can('visits.create')<x-btn :href="route('visits.create', ['patient' => $patient->id])" icon="log-in">Sign in to clinic</x-btn>@endcan
                @endif
            @endif
            @can('patients.update')<x-btn :href="route('patients.edit', $patient)" variant="secondary" icon="pencil">Edit</x-btn>@endcan
            @if($medical)
                <div class="relative" x-data="{ o: false }" @click.outside="o = false">
                    <x-btn variant="secondary" @click="o = !o" icon="printer">Print <x-icon name="chevron-down" class="h-3.5 w-3.5"/></x-btn>
                    <div x-show="o" x-cloak class="absolute right-0 z-20 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-pop">
                        <a href="{{ route('patients.card', $patient) }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="id-card" class="h-4 w-4 text-slate-400"/> Health summary card</a>
                        <a href="{{ route('patients.report', $patient) }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="file-text" class="h-4 w-4 text-slate-400"/> Complete health report</a>
                    </div>
                </div>
            @endif
            @can('patients.archive')
                @if($patient->status === 'active')
                    <x-btn variant="ghost" icon="archive" @click="$dispatch('open-modal', 'archive')">Archive</x-btn>
                @else
                    <form method="POST" action="{{ route('patients.restore', $patient) }}" data-confirm="Return {{ $patient->first_name }} to the active register?" data-confirm-label="Restore" data-confirm-tone="primary">@csrf<x-btn type="submit" variant="soft" icon="archive-restore">Restore</x-btn></form>
                @endif
            @endcan
        </div>
    </div>

    @if($medical)
        <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-slate-200/70 text-sm sm:grid-cols-4 lg:grid-cols-7">
            @foreach([
                ['Blood group', $patient->blood_group ?? '–'], ['Genotype', $patient->genotype ?? '–'],
                ['Weight', $patient->weight_kg ? $patient->weight_kg.' kg' : '–'], ['Height', $patient->height_cm ? $patient->height_cm.' cm' : '–'],
                ['BMI', $patient->bmi ?? '–'], ['Visits this term', $termVisits.($frequent ? ' ⚑' : '')], ['Last visit', $lastVisit ? $lastVisit->arrived_at->format('d M Y') : 'Never'],
            ] as [$k, $v])
                <div class="bg-white px-4 py-3"><dt class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-400">{{ $k }}</dt><dd class="mt-0.5 font-semibold text-slate-800">{{ $v }}</dd></div>
            @endforeach
        </dl>
    @endif
</x-card>

{{-- ------------------------------------------------------------------ tabs --}}
<div x-data="{ tab: '{{ $active }}' }">
    <div class="no-print mb-5 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-card scroll-thin" role="tablist">
        @foreach($tabs as $key => [$label, $icon])
            <button type="button" role="tab" @click="tab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')" :aria-selected="tab === '{{ $key }}'"
                    class="flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition"
                    :class="tab === '{{ $key }}' ? 'bg-brand-600 text-white shadow-brand' : 'text-slate-600 hover:bg-slate-100'">
                <x-icon :name="$icon" class="h-4 w-4"/> {{ $label }}
            </button>
        @endforeach
    </div>

    <div x-show="tab === 'overview'">@include('patients.tabs.overview')</div>
    @if($medical)
        <div x-show="tab === 'medical'" x-cloak>@include('patients.tabs.medical')</div>
    @endif
    <div x-show="tab === 'guardians'" x-cloak>@include('patients.tabs.guardians')</div>
    @if($medical)
        <div x-show="tab === 'history'" x-cloak>@include('patients.tabs.history')</div>
        <div x-show="tab === 'vitals'" x-cloak>@include('patients.tabs.vitals')</div>
        <div x-show="tab === 'immunisations'" x-cloak>@include('patients.tabs.immunisations')</div>
        @can('lab.view')<div x-show="tab === 'lab'" x-cloak>@include('patients.tabs.lab')</div>@endcan
        <div x-show="tab === 'documents'" x-cloak>@include('patients.tabs.documents')</div>
    @endif
</div>

@can('patients.archive')
<x-modal name="archive" title="Archive {{ $patient->first_name }}'s record" icon="archive">
    <form method="POST" action="{{ route('patients.archive', $patient) }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">The record is kept for the retention period and can be restored. Nothing is deleted.</p>
        <x-field label="Reason" name="status" type="select" :options="['graduated' => 'Graduated', 'withdrawn' => 'Withdrawn', 'transferred' => 'Transferred to another school']" required/>
        <x-field label="Note" name="archive_reason" placeholder="Optional"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="archive">Archive record</x-btn></div>
    </form>
</x-modal>
@endcan
@endsection
