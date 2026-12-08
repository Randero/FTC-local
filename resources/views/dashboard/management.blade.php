@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $actions = collect([
        ['label' => 'Summary reports', 'url' => route('reports.index'), 'icon' => 'chart-column', 'perm' => 'reports.view'],
        ['label' => 'Who is in sick bay', 'url' => \Illuminate\Support\Facades\Route::has('sickbay.status') ? route('sickbay.status') : '#', 'icon' => 'bed-double', 'perm' => 'sickbay.status'],
    ])->filter(fn ($a) => $user->can($a['perm']))->values()->all();
@endphp
@include('dashboard._header', ['actions' => $actions, 'subtitle' => ($term ? $term->label : 'Recent months').': anonymised summary. No names or clinical notes are shown here.'])

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6" aria-label="Summary">
    <x-stat icon="footprints" tone="blue" label="Clinic visits" :value="number_format($stats['visits'])" hint="This term"/>
    <x-stat icon="users" tone="teal" label="Different students" :value="number_format($stats['students'])" hint="Seen this term"/>
    <x-stat icon="bed-double" tone="violet" label="In sick bay now" :value="$stats['sickbay_now']"/>
    <x-stat icon="door-open" tone="amber" label="Sick bay admissions" :value="$stats['admissions']" hint="This term"/>
    <x-stat icon="ambulance" tone="rose" label="Hospital referrals" :value="$stats['referrals']" hint="This term"/>
    <x-stat icon="house" tone="green" label="Sent home" :value="$stats['sent_home']" hint="This term"/>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.75fr_1fr]">
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Visits per day</h3>
        <p class="mb-4 text-sm text-slate-500">The last 14 days</p>
        <x-chart :spec="$charts['daily']" height="h-72"/>
    </x-card>
    @include('dashboard._alerts')
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Most common illnesses</h3>
        <p class="mb-4 text-sm text-slate-500">By diagnosis, this term</p>
        <x-chart :spec="$diagnosisChart" height="h-80"/>
    </x-card>
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Visits by class</h3>
        <p class="mb-4 text-sm text-slate-500">Last 30 days</p>
        <x-chart :spec="$charts['byClass']" height="h-80"/>
    </x-card>
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Visits by hostel</h3>
        <p class="mb-4 text-sm text-slate-500">Last 30 days</p>
        <x-chart :spec="$charts['byHostel']" height="h-80"/>
    </x-card>
</div>
@endsection
