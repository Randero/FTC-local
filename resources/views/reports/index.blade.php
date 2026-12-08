@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<x-page-header title="Reports" subtitle="Filter by date, term, class, gender and hostel. Print on the school letterhead or export to PDF and Excel."/>

@unless($detailed)
    <x-alert tone="info" title="Summary access" class="mb-6">Your role sees anonymised summaries: no student names or clinical notes appear in the reports below.</x-alert>
@endunless

@foreach($groups as $group => $reports)
    <h3 class="mb-3 mt-6 text-sm font-semibold uppercase tracking-wide text-slate-400 first:mt-0">{{ $group }}</h3>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach($reports as $key => $r)
            <a href="{{ route('reports.show', $key) }}" class="group flex gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$r['icon']" class="h-6 w-6"/></span>
                <span class="min-w-0"><span class="flex items-center gap-2 font-semibold text-slate-900 group-hover:text-brand-600">{{ $r['title'] }}@if($r['identifiable'])<x-icon name="user-round" class="h-3.5 w-3.5 text-slate-400" title="Shows student names"/>@endif</span>
                    <span class="mt-0.5 block text-sm text-slate-500">{{ $r['description'] }}</span></span>
            </a>
        @endforeach
    </div>
@endforeach

@can('patients.medical')
    <h3 class="mb-3 mt-8 text-sm font-semibold uppercase tracking-wide text-slate-400">Individual student</h3>
    <x-card>
        <div class="flex flex-wrap items-center gap-6" x-data="{ p: null }" @patient-picked.window="p = $event.detail">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-600"><x-icon name="file-user" class="h-6 w-6"/></span>
            <div class="min-w-[14rem]"><p class="font-semibold text-slate-900">Individual student health report</p><p class="text-sm text-slate-500">The complete health history for a parent, a transfer or graduation.</p></div>
            <div class="min-w-[18rem] flex-1"><x-patient-picker :label="null" :required="false" :autofocus="false" :all="true" name="student"/></div>
            <a :href="p ? '{{ url('patients') }}/' + p.id + '/report' : '#'" :class="p ? '' : 'pointer-events-none opacity-50'" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-brand hover:bg-brand-700">Open report</a>
        </div>
    </x-card>
@endcan
@endsection
