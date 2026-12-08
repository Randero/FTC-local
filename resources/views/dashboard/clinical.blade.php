@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $actions = collect([
        ['label' => 'Sign in a student', 'url' => route('visits.create'), 'icon' => 'plus', 'perm' => 'visits.create'],
        ['label' => 'Visit queue', 'url' => route('visits.queue'), 'icon' => 'list-ordered', 'perm' => 'visits.view'],
        ['label' => 'Emergency protocols', 'url' => \Illuminate\Support\Facades\Route::has('protocols.index') ? route('protocols.index') : '#', 'icon' => 'siren', 'perm' => 'protocols.view'],
    ])->filter(fn ($a) => $user->can($a['perm']))->values()->all();
@endphp
@include('dashboard._header', ['actions' => $actions, 'subtitle' => "Here's how the clinic is doing today."])

{{-- ---- today ---- --}}
<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Today">
    <x-stat icon="footprints" tone="blue" label="Visits today" :value="$stats['visits']" hint="Students seen or waiting" :href="route('visits.index', ['date' => today()->toDateString()])"/>
    <x-stat icon="hourglass" tone="amber" label="Waiting now" :value="$stats['waiting']" :hint="$stats['waiting'] ? 'Open the queue' : 'Nobody waiting'" :href="route('visits.queue')" :pulse="$stats['waiting'] > 0"/>
    <x-stat icon="bed-double" tone="violet" label="In sick bay" :value="$stats['sickbay']" :hint="'of '.$beds['total'].' beds'" :href="\Illuminate\Support\Facades\Route::has('sickbay.index') ? route('sickbay.index') : null"/>
    <x-stat icon="ambulance" tone="rose" label="Referred today" :value="$stats['referred']" hint="To hospital"/>
    <x-stat icon="house" tone="green" label="Sent home" :value="$stats['sent_home']" hint="After clinic review"/>
</section>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.75fr_1fr]">
    <x-card>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div><h3 class="text-base font-semibold text-slate-900">Visits per day</h3><p class="text-sm text-slate-500">The last 14 days</p></div>
            <x-btn :href="route('reports.index')" variant="ghost" size="sm" icon="chart-column">All reports</x-btn>
        </div>
        <x-chart :spec="$charts['daily']" height="h-72"/>
    </x-card>
    @include('dashboard._alerts')
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[1.75fr_1fr]">
    {{-- live queue --}}
    <x-card>
        <div class="mb-3 flex items-center justify-between">
            <div><h3 class="text-base font-semibold text-slate-900">Waiting room</h3><p class="text-sm text-slate-500">Emergencies first, then longest wait</p></div>
            <x-btn :href="route('visits.queue')" variant="ghost" size="sm" icon="arrow-right">Open queue</x-btn>
        </div>
        @if($queue->isEmpty())
            <x-empty icon="armchair" title="Nobody is waiting">New sign-ins appear here as soon as they arrive.</x-empty>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($queue as $v)
                    <li class="flex items-center gap-3 py-3">
                        <x-patient-chip :patient="$v->patient" :link="false" class="flex-1"/>
                        <span class="hidden max-w-[11rem] truncate text-sm text-slate-500 sm:block">{{ $v->hiddenFrom($user) ? 'Restricted visit' : $v->complaint }}</span>
                        <x-badge :tone="\App\Support\Lists::tone($v->priority)" dot>{{ ucfirst($v->priority) }}</x-badge>
                        <span class="w-14 text-right text-xs tabular-nums text-slate-500">{{ $v->waitingMinutes() }} min</span>
                        <x-btn :href="route('visits.show', $v)" size="xs" variant="soft">Open</x-btn>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{-- sick bay now --}}
    <x-card>
        <div class="mb-3 flex items-center justify-between">
            <div><h3 class="text-base font-semibold text-slate-900">In the sick bay</h3><p class="text-sm text-slate-500">Currently admitted</p></div>
            @if($admissions->count())<x-badge tone="violet">{{ $stats['sickbay'] }}</x-badge>@endif
        </div>
        @if($admissions->isEmpty())
            <x-empty icon="bed-double" title="Sick bay is empty">Admitted students will be listed here.</x-empty>
        @else
            <ul class="space-y-1">
                @foreach($admissions as $a)
                    <li class="flex items-center gap-3 rounded-xl px-1 py-2">
                        <x-patient-chip :patient="$a->patient" :sub="($a->bed?->ward?->name ?? 'No bed').' · '.($a->bed?->label ?? '–')" class="flex-1"/>
                        <span class="text-xs tabular-nums {{ $a->isLongStay() ? 'font-semibold text-amber-600' : 'text-slate-500' }}">{{ $a->lengthLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Top 10 complaints</h3>
        <p class="mb-4 text-sm text-slate-500">Last 30 days</p>
        <x-chart :spec="$charts['complaints']" height="h-80"/>
    </x-card>
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Visits by class</h3>
        <p class="mb-4 text-sm text-slate-500">Last 30 days</p>
        <x-chart :spec="$charts['byClass']" height="h-80"/>
    </x-card>
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Visits by hostel</h3>
        <p class="mb-4 text-sm text-slate-500">Last 30 days, boarding and day</p>
        <x-chart :spec="$charts['byHostel']" height="h-80"/>
    </x-card>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <x-card>
        <h3 class="text-base font-semibold text-slate-900">Weekly trend</h3>
        <p class="mb-4 text-sm text-slate-500">Last 8 weeks</p>
        <x-chart :spec="$charts['weekly']" height="h-64"/>
    </x-card>
    <x-card>
        <div class="mb-3 flex items-center justify-between">
            <div><h3 class="text-base font-semibold text-slate-900">Follow-ups due</h3><p class="text-sm text-slate-500">Students asked to return for review</p></div>
            <x-btn :href="route('followups.index')" variant="ghost" size="sm" icon="arrow-right">All</x-btn>
        </div>
        @if($followUps->isEmpty())
            <x-empty icon="calendar-check" title="No follow-ups due"/>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach($followUps as $v)
                    <li class="flex items-center gap-3 py-2.5">
                        <x-patient-chip :patient="$v->patient" class="flex-1"/>
                        <x-badge :tone="$v->follow_up_date->isPast() && ! $v->follow_up_date->isToday() ? 'red' : 'amber'">{{ $v->follow_up_date->isToday() ? 'Today' : $v->follow_up_date->format('d M') }}</x-badge>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

@if($canBackup)
    <x-card class="mt-6">
        <div class="flex flex-wrap items-center gap-x-8 gap-y-3">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $lastBackup && $lastBackup->created_at->gt(now()->subDays(config('clinic.backup_reminder_days', 5))) ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}"><x-icon name="database-backup" class="h-5 w-5"/></span>
                <div>
                    <p class="text-sm font-semibold text-slate-800">Backup status</p>
                    <p class="text-xs text-slate-500">{{ $lastBackup ? 'Last backup '.$lastBackup->created_at->diffForHumans().' ('.$lastBackup->created_at->format('d M Y, H:i').', '.$lastBackup->sizeLabel().')' : 'No backup has been made yet. Use Manage backups to make one.' }}</p>
                </div>
            </div>
            @if($userCount !== null)<div class="text-sm text-slate-500"><b class="text-slate-800">{{ $userCount }}</b> active staff accounts</div>@endif
            <x-btn :href="route('backups.index')" variant="secondary" size="sm" icon="hard-drive-download" class="ml-auto">Back up now</x-btn>
        </div>
    </x-card>
@endif
@endsection
