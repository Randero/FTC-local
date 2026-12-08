@extends('layouts.print')
@section('title', 'Prescription '.$rx->rx_no)

@section('content')
@php($p = $rx->patient)
@php(\App\Support\Verification::describe('Prescription', $rx->rx_no, 'Prescription', \App\Support\Verification::mask($p->full_name).' · '.$p->class_label, $rx->items->count().' item(s) written on '.$rx->created_at->format('d M Y'), $rx->items->map(fn ($i) => [$i->item_id, $i->dose_qty, $i->frequency, $i->duration_days, $i->quantity])->all()))
@include('partials.doc-title', ['title' => 'Prescription', 'subtitle' => 'School clinic prescription', 'ref' => $rx->rx_no, 'date' => $rx->created_at->format('d F Y, H:i')])
<table class="mb-5 w-full border border-slate-300 text-sm">
    <tr class="border-b border-slate-200"><td class="w-28 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Patient</td><td class="px-3 py-2 font-medium">{{ $p->full_name }}</td><td class="w-28 bg-slate-50 px-3 py-2 font-semibold text-slate-600">Class</td><td class="px-3 py-2">{{ $p->class_label }}</td></tr>
    <tr class="border-b border-slate-200"><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Age / weight</td><td class="px-3 py-2">{{ $p->age_label }} · {{ $rx->weight_kg ?? $p->weight_kg ?? '–' }} kg</td><td class="bg-slate-50 px-3 py-2 font-semibold text-slate-600">Allergies</td><td class="px-3 py-2">{{ $p->allergies->pluck('allergen')->implode(', ') ?: 'None known' }}</td></tr>
</table>
<p class="mb-2 text-2xl font-black text-slate-400">℞</p>
<table class="mb-6 w-full text-sm">
    <thead><tr class="border-b-2 border-slate-400 text-left text-[11px] uppercase tracking-wider text-slate-500"><th class="py-1.5">Drug</th><th>Dose</th><th>Frequency</th><th>Days</th><th>Route</th><th class="text-right">Qty</th></tr></thead>
    <tbody>
    @foreach($rx->items as $i)
        <tr class="border-b border-slate-200 align-top"><td class="py-2"><b>{{ $i->item->full_label }}</b>@if($i->instructions)<span class="block text-xs text-slate-500">{{ $i->instructions }}</span>@endif</td><td>{{ rtrim(rtrim(number_format($i->dose_qty, 2), '0'), '.') }} {{ $i->item->unit }}</td><td>{{ $i->frequency }}</td><td>{{ $i->duration_days }}</td><td>{{ $i->route }}</td><td class="text-right font-semibold">{{ rtrim(rtrim(number_format($i->quantity, 2), '0'), '.') }}</td></tr>
    @endforeach
    </tbody>
</table>
@if($rx->notes)<p class="mb-6 text-sm"><b>Notes:</b> {{ $rx->notes }}</p>@endif
<div class="doc-sign"><div><b class="text-slate-800">{{ $rx->prescriber->name }}</b><br>{{ $rx->prescriber->role?->name }}<br>Signature and stamp</div><div>Dispensed by (name, signature, date)</div></div>
@endsection
