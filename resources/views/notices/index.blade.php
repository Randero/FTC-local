@extends('layouts.app')
@section('title', 'Class notices')

@section('content')
<x-page-header title="Class notices" :subtitle="'Students from '.$scope.' who were seen at the clinic. Only the outcome is shown: no diagnosis or clinical notes.'"/>

<div class="mb-4 flex flex-wrap gap-2 text-sm">
    @foreach([1 => 'Today', 3 => 'Last 3 days', 7 => 'Last 7 days', 14 => 'Last 14 days'] as $d => $l)
        <a href="{{ route('notices.index', ['days' => $d]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $days === $d ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }}</a>
    @endforeach
</div>

@if($inSickBay->isNotEmpty())
<x-card class="mb-6 !border-violet-200">
    <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-slate-900"><x-icon name="bed-double" class="h-5 w-5 text-violet-500"/> Currently in the sick bay <x-badge tone="violet">{{ $inSickBay->count() }}</x-badge></h3>
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach($inSickBay as $a)
            <div class="flex items-center gap-3 rounded-xl border border-violet-200 bg-violet-50 px-4 py-3"><x-patient-chip :patient="$a->patient" :link="false" :sub="$a->patient->class_label.' · since '.$a->admitted_at->format('D H:i')"/></div>
        @endforeach
    </div>
</x-card>
@endif

<x-card :padded="false">@include('notices._list', ['notices' => $notices])</x-card>
@endsection
