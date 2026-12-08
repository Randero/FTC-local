@extends('layouts.app')
@section('title', 'Printable forms')

@section('content')
<x-page-header title="Printable forms for downtime" subtitle="Keep a stack of these in the clinic. When the power or the network fails, fill them in by hand and enter the records afterwards."/>

<x-alert tone="info" title="Entering paper records later" class="mb-6">When you sign a student in from a paper sheet, tick <b>“Entering this visit later”</b> on the sign-in screen and give the real arrival time. Vital signs, notes and prescriptions are then saved against the correct visit.</x-alert>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach($forms as $key => [$title, $desc, $icon])
        <a href="{{ route('forms.show', $key) }}" target="_blank" class="group flex gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="h-6 w-6"/></span>
            <span class="min-w-0"><span class="flex items-center gap-2 font-semibold text-slate-900 group-hover:text-brand-600">{{ $title }}<x-icon name="printer" class="h-3.5 w-3.5 text-slate-400"/></span><span class="mt-0.5 block text-sm text-slate-500">{{ $desc }}</span></span>
        </a>
    @endforeach
</div>
@endsection
