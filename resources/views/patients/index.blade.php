@extends('layouts.app')
@section('title', 'Patients')

@section('content')
@php($status = request('status', 'active'))
<x-page-header title="Patients" subtitle="Students and staff registered at the clinic. Search by name, admission number, clinic number or class.">
    @can('patients.import')<x-btn :href="route('patients.import')" variant="secondary" icon="file-up">Import</x-btn>@endcan
    @can('patients.create')<x-btn :href="route('patients.create')" icon="user-plus">Register patient</x-btn>@endcan
</x-page-header>

{{-- quick filters --}}
<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach([['active', 'Active', $totals['active']], ['archived', 'Archived', $totals['archived']], ['all', 'Everyone', $totals['active'] + $totals['archived']]] as [$key, $label, $n])
        <a href="{{ route('patients.index', array_merge(request()->except('status', 'page'), ['status' => $key])) }}"
           class="rounded-full px-3.5 py-1.5 font-medium transition {{ $status === $key ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $label }} <span class="ml-1 tabular-nums opacity-80">{{ number_format($n) }}</span></a>
    @endforeach
    @if($canMedical)
        <a href="{{ route('patients.index', array_merge(request()->except('page'), ['alert' => request()->boolean('alert') ? null : 1])) }}"
           class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 font-medium transition {{ request()->boolean('alert') ? 'bg-red-600 text-white' : 'bg-white text-red-600 shadow-card' }}"><x-icon name="triangle-alert" class="h-3.5 w-3.5"/> Medical alerts <span class="tabular-nums opacity-80">{{ $totals['alerts'] }}</span></a>
    @endif
</div>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <input type="hidden" name="status" value="{{ $status }}">
        <div class="relative sm:col-span-2 lg:col-span-2">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/>
            <input name="q" value="{{ request('q') }}" placeholder="Name, admission no., clinic no." class="input !pl-10" autofocus>
        </div>
        <select name="class" class="input"><option value="">All classes</option>@foreach($classes as $id => $n)<option value="{{ $id }}" @selected(request('class') == $id)>{{ $n }}</option>@endforeach</select>
        <select name="arm" class="input"><option value="">All arms</option>@foreach($arms as $id => $n)<option value="{{ $id }}" @selected(request('arm') == $id)>{{ $n }}</option>@endforeach</select>
        <select name="hostel" class="input"><option value="">All hostels</option>@foreach($hostels as $id => $n)<option value="{{ $id }}" @selected(request('hostel') == $id)>{{ $n }}</option>@endforeach</select>
        <select name="house" class="input"><option value="">All houses</option>@foreach($houses as $id => $n)<option value="{{ $id }}" @selected(request('house') == $id)>{{ $n }}</option>@endforeach</select>
        <select name="gender" class="input"><option value="">Any gender</option><option value="male" @selected(request('gender') === 'male')>Male</option><option value="female" @selected(request('gender') === 'female')>Female</option></select>
        <select name="residence" class="input"><option value="">Boarding and day</option><option value="boarding" @selected(request('residence') === 'boarding')>Boarding</option><option value="day" @selected(request('residence') === 'day')>Day</option></select>
        <select name="type" class="input"><option value="">Students and staff</option><option value="student" @selected(request('type') === 'student')>Students</option><option value="staff" @selected(request('type') === 'staff')>Staff</option></select>
        <div class="flex gap-2 sm:col-span-2">
            <x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn>
            @if(request()->hasAny(['q', 'class', 'arm', 'house', 'hostel', 'gender', 'residence', 'type', 'alert']))<x-btn :href="route('patients.index', ['status' => $status])" variant="secondary">Clear</x-btn>@endif
        </div>
    </form>

    @if($patients->isEmpty())
        <x-empty icon="users" title="No patients match">Try a different search or clear the filters.</x-empty>
    @else
        <div class="overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Patient</th><th>Admission no.</th><th>Class</th><th>Gender · Age</th><th>Residence</th><th>Status</th><th class="text-right"></th></tr></thead>
                <tbody>
                @foreach($patients as $p)
                    <tr>
                        <td><x-patient-chip :patient="$p" :sub="$p->clinic_no"/></td>
                        <td class="font-mono text-xs text-slate-600">{{ $p->admission_no ?? $p->staff_no ?? '–' }}</td>
                        <td>{{ $p->class_label }}@if($p->house)<span class="block text-xs text-slate-500">{{ $p->house->name }}</span>@endif</td>
                        <td>{{ ucfirst($p->gender ?? '–') }} · {{ $p->age_label }}</td>
                        <td>@if($p->residence === 'boarding')<x-badge tone="violet">Boarding</x-badge>@else<x-badge>Day</x-badge>@endif @if($p->hostel)<span class="ml-1 text-xs text-slate-500">{{ $p->hostel->name }}</span>@endif</td>
                        <td>
                            @if($p->status !== 'active')<x-badge tone="amber">{{ ucfirst($p->status) }}</x-badge>
                            @elseif($p->has_alert && $canMedical)<x-badge tone="red" dot>Medical alert</x-badge>
                            @else<x-badge tone="green" dot>Active</x-badge>@endif
                        </td>
                        <td class="text-right"><x-btn :href="route('patients.show', $p)" size="xs" variant="soft">Open</x-btn></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $patients->links() }}
    @endif
</x-card>
@endsection
