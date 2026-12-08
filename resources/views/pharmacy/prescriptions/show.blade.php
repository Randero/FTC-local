@extends('layouts.app')
@section('title', $prescription->rx_no)

@section('content')
<x-page-header :title="'Prescription '.$prescription->rx_no" :subtitle="'Written by '.$prescription->prescriber->name.' · '.$prescription->created_at->format('d M Y, H:i')" :back="[auth()->user()->can('pharmacy.dispense') ? route('prescriptions.index') : route('visits.show', $prescription->visit_id), auth()->user()->can('pharmacy.dispense') ? 'Dispensing queue' : 'Back to the visit']">
    <x-badge :tone="\App\Support\Lists::tone($prescription->status)" dot class="!px-3 !py-1 !text-sm">{{ ucfirst($prescription->status) }}</x-badge>
    <x-btn :href="route('prescriptions.print', $prescription)" variant="secondary" icon="printer">Print</x-btn>
    @if(! in_array($prescription->status, ['dispensed', 'cancelled']))
        <form method="POST" action="{{ route('prescriptions.cancel', $prescription) }}" data-confirm="Cancel the undispensed part of this prescription?" data-confirm-label="Cancel prescription">@csrf<x-btn type="submit" variant="ghost" icon="ban" class="text-red-600">Cancel</x-btn></form>
    @endif
</x-page-header>

@if($prescription->allergy_override_reason)
    <x-alert tone="warning" title="Prescribed despite a safety warning" class="mb-5">{{ $prescription->allergy_override_reason }}</x-alert>
@endif
@if($prescription->notes)<x-alert tone="info" title="Note from the prescriber" class="mb-5">{{ $prescription->notes }}</x-alert>@endif

<form method="POST" action="{{ route('prescriptions.dispense', $prescription) }}" class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    @csrf
    <div class="min-w-0 space-y-4">
        @foreach($lines as $l)
            @php($pi = $l['line'])
            @php($hasAllergy = collect($l['warnings'])->contains('type', 'allergy'))
            <x-card class="{{ $hasAllergy ? '!ring-2 !ring-red-400' : '' }}">
                <div class="flex flex-wrap items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="pill" class="h-5 w-5"/></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold text-slate-900">{{ $pi->item->full_label }}</p>
                        <p class="text-sm text-slate-600">{{ $pi->directions() }}@if($pi->instructions) · <i>{{ $pi->instructions }}</i>@endif</p>
                        <p class="mt-1 text-xs text-slate-500">Prescribed <b>{{ rtrim(rtrim(number_format($pi->quantity, 2), '0'), '.') }}</b> · dispensed <b>{{ rtrim(rtrim(number_format($pi->quantity_dispensed, 2), '0'), '.') }}</b> · still to give <b class="text-slate-800">{{ rtrim(rtrim(number_format($pi->remaining(), 2), '0'), '.') }}</b> {{ $pi->item->unit }}</p>
                    </div>
                    <x-badge :tone="\App\Support\Lists::tone($pi->status)" dot>{{ ucfirst($pi->status) }}</x-badge>
                </div>

                @foreach($l['warnings'] as $w)
                    <p class="mt-3 flex items-start gap-2 rounded-lg px-3 py-2 text-sm {{ $w['level'] === 'danger' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}"><x-icon name="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"/><span><b class="uppercase">{{ $w['type'] }}:</b> {{ $w['message'] }}</span></p>
                @endforeach

                <div class="mt-4 rounded-xl bg-slate-50/70 p-3.5">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Stock to be used (earliest expiry first)</p>
                    @forelse($l['batches']->take(3) as $b)
                        <div class="flex items-center justify-between text-sm"><span class="font-mono text-xs">{{ $b->batch_no }}</span><span class="text-slate-600">{{ rtrim(rtrim(number_format($b->quantity_remaining, 2), '0'), '.') }} {{ $pi->item->unit }}</span><x-badge :tone="$b->daysToExpiry() !== null && $b->daysToExpiry() <= 90 ? 'amber' : 'slate'">{{ $b->expires_on?->format('M Y') ?? 'No expiry' }}</x-badge></div>
                    @empty
                        <p class="text-sm font-medium text-red-600">Nothing usable in stock.</p>
                    @endforelse
                    @if($l['expiredStock'] > 0)<p class="mt-2 text-xs font-medium text-red-600">{{ rtrim(rtrim(number_format($l['expiredStock'], 2), '0'), '.') }} {{ $pi->item->unit }} expired and blocked.</p>@endif
                </div>

                @if($canDispense && $pi->remaining() > 0 && $pi->status !== 'cancelled')
                    <div class="mt-4 flex flex-wrap items-end gap-4">
                        <div class="w-40"><label class="mb-1 block text-xs font-semibold text-slate-600">Dispense now ({{ $pi->item->unit }})</label>
                            <input type="number" step="0.01" min="0" max="{{ min($pi->remaining(), $l['available']) }}" name="dispense[{{ $pi->id }}]" value="{{ min($pi->remaining(), $l['available']) }}" class="input tabular-nums"></div>
                        @if($boarder)<label class="flex cursor-pointer items-center gap-2 pb-2.5 text-sm text-slate-600"><input type="checkbox" name="supervise[{{ $pi->id }}]" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600"> Supervised doses (boarder / sick bay)</label>@endif
                    </div>
                @endif
            </x-card>
        @endforeach

        @if($dispensings->isNotEmpty())
        <x-section title="Already dispensed" icon="package-check" :padded="false">
            <table class="tbl tbl-compact mt-3"><thead><tr><th>When</th><th>Drug</th><th>Batch</th><th class="text-right">Quantity</th><th>By</th><th></th></tr></thead><tbody>
            @foreach($dispensings as $d)
                <tr><td>{{ $d->dispensed_at->format('d M, H:i') }}</td><td class="font-medium text-slate-800">{{ $d->item->display_name }}</td><td class="font-mono text-xs">{{ $d->batch->batch_no }}</td><td class="text-right tabular-nums">{{ rtrim(rtrim(number_format($d->quantity, 2), '0'), '.') }}</td><td>{{ $d->dispenser->name }}</td>
                    <td class="text-right"><a href="{{ route('prescriptions.label', $d->prescription_item_id) }}" class="link text-xs">Label</a></td></tr>
            @endforeach
            </tbody></table>
        </x-section>
        @endif
    </div>

    <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
        <x-section title="Patient" icon="user-round">
            <x-patient-chip :patient="$patient"/>
            <dl class="mt-3 space-y-2 text-sm"><div class="flex justify-between"><dt class="text-slate-500">Weight</dt><dd class="font-medium text-slate-800">{{ $prescription->weight_kg ?? $patient->weight_kg ?? '–' }} kg</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Residence</dt><dd class="font-medium text-slate-800">{{ ucfirst($patient->residence) }}</dd></div></dl>
            <div class="mt-3 border-t border-slate-100 pt-3">
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wide text-slate-400">Allergies</p>
                @forelse($patient->allergies as $a)<x-badge :tone="\App\Support\Lists::tone($a->severity)" dot class="mb-1 mr-1">{{ $a->allergen }}</x-badge>@empty<p class="text-sm text-emerald-600">None known</p>@endforelse
            </div>
        </x-section>

        @if($canDispense)
        <x-card>
            @if(collect($lines)->contains(fn ($l) => collect($l['warnings'])->contains('type', 'allergy')) && ! $prescription->allergy_override_reason)
                <label class="mb-4 flex cursor-pointer items-start gap-2.5 rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-800"><input type="checkbox" name="override" value="1" class="mt-0.5 h-4 w-4 rounded border-red-300 text-red-600"> I have confirmed this allergy conflict with the prescriber</label>
            @endif
            <x-btn type="submit" icon="package-check" class="w-full !py-3">Dispense</x-btn>
            <p class="mt-2 text-xs text-slate-500">Expired and quarantined batches are never used.</p>
        </x-card>
        @elseif($patient->status !== 'active')
            <x-alert tone="warning">This patient is archived. Restore the record before dispensing.</x-alert>
        @endif
    </aside>
</form>
@endsection
