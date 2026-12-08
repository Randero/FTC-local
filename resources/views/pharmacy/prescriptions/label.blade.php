@extends('layouts.print')
@section('title', 'Drug label')

@section('content')
@php($p = $rx->patient)
{{-- The school letterhead above is replaced by a compact label --}}
<style>.lh, .doc-foot { display: none !important; }</style>
<div class="mx-auto max-w-[110mm] rounded-xl border-2 border-slate-800 p-4">
    <div class="mb-2 flex items-center justify-between border-b border-slate-300 pb-2"><b class="text-sm uppercase tracking-wide" style="color:#12315e">{{ \App\Models\School::current()->short_name ?: \App\Models\School::current()->name }} · Clinic</b><span class="text-[10px] text-slate-500">{{ now()->format('d M Y') }}</span></div>
    <p class="text-lg font-black leading-tight">{{ $p->full_name }}</p>
    <p class="mb-2 text-xs text-slate-600">{{ $p->class_label }} · {{ $p->clinic_no }}</p>
    <p class="text-base font-bold">{{ $pi->item->full_label }}</p>
    <p class="my-1.5 rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold">{{ $pi->directions() }}</p>
    @if($pi->instructions)<p class="text-xs"><b>Note:</b> {{ $pi->instructions }}</p>@endif
    <div class="mt-2 grid grid-cols-3 gap-2 border-t border-slate-300 pt-2 text-[11px] text-slate-600">
        <div><b class="block text-slate-800">{{ rtrim(rtrim(number_format($last?->quantity ?? $pi->quantity_dispensed, 2), '0'), '.') }} {{ $pi->item->unit }}</b>Quantity</div>
        <div><b class="block text-slate-800">{{ $last?->batch?->batch_no ?? '–' }}</b>Batch</div>
        <div><b class="block text-slate-800">{{ $last?->batch?->expires_on?->format('M Y') ?? '–' }}</b>Expires</div>
    </div>
    <p class="mt-2 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500">Keep out of reach of children</p>
</div>
@endsection
