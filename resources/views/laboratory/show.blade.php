@extends('layouts.app')
@section('title', $lab->request_no)

@section('content')
@php
    $canResult = auth()->user()->can('lab.result') && $lab->status !== 'cancelled';
    $statusLabel = ['requested' => 'Waiting for sample', 'collected' => 'Sample collected', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$lab->status];
    $flagTone = ['normal' => 'green', 'low' => 'amber', 'high' => 'red', 'abnormal' => 'red'];
@endphp
<x-page-header :title="'Laboratory request '.$lab->request_no" :subtitle="'Requested by '.$lab->requester->name.' · '.$lab->requested_at->format('d M Y, H:i')" :back="[route('lab.index'), 'Laboratory']">
    <x-badge :tone="$lab->status === 'completed' ? 'green' : ($lab->status === 'cancelled' ? 'slate' : ($lab->status === 'collected' ? 'blue' : 'amber'))" dot class="!px-3 !py-1 !text-sm">{{ $statusLabel }}</x-badge>
    @if($lab->priority === 'urgent')<x-badge tone="amber" class="!px-3 !py-1 !text-sm"><x-icon name="zap" class="h-3.5 w-3.5"/> Urgent</x-badge>@endif
    @if($lab->items->contains(fn ($i) => $i->resulted_at))<x-btn :href="route('lab.print', $lab)" variant="secondary" icon="printer" target="_blank">Print result slip</x-btn>@endif
    @if($lab->status === 'requested' && $canResult)
        <form method="POST" action="{{ route('lab.collect', $lab) }}">@csrf<x-btn type="submit" variant="secondary" icon="test-tube-diagonal">Sample collected</x-btn></form>
    @endif
</x-page-header>

<x-patient-banner :patient="$lab->patient"/>

<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="min-w-0">
        @if($lab->status === 'cancelled')<x-alert tone="warning" title="Cancelled" class="mb-5">{{ $lab->cancelled_reason }}</x-alert>@endif

        <form method="POST" action="{{ route('lab.results', $lab) }}">
            @csrf @method('PUT')
            <x-card :padded="false">
                <div class="divide-y divide-slate-100">
                    @foreach($lab->items as $i)
                        @php($t = $i->test)
                        <div class="grid gap-3 p-5 md:grid-cols-[1fr_16rem] md:items-start">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900">{{ $t->name }}</p>
                                <p class="text-xs text-slate-500">{{ collect([$t->category, $t->specimen])->filter()->implode(' · ') }}@if($t->referenceLabel()) · Normal: {{ $t->referenceLabel() }}@endif</p>
                                @if($i->resulted_at)<p class="mt-1 text-xs text-slate-400">Result by {{ $i->resulter?->name }} · {{ $i->resulted_at->format('d M, H:i') }}</p>@endif
                            </div>
                            <div>
                                @if($canResult)
                                    @php($name = "results[{$i->id}]")
                                    @if($t->result_type === 'choice')
                                        <select name="{{ $name }}[value]" class="input"><option value="">Choose the result</option>
                                            @foreach($t->optionList() as $o)<option value="{{ $o }}" @selected(old("results.{$i->id}.value", $i->result_value) === $o)>{{ $o }}</option>@endforeach
                                        </select>
                                    @elseif($t->result_type === 'numeric')
                                        <div class="flex items-center gap-2"><input type="text" inputmode="decimal" name="{{ $name }}[value]" value="{{ old("results.{$i->id}.value", $i->result_value) }}" class="input tabular-nums" placeholder="Result">@if($t->unit)<span class="shrink-0 text-sm text-slate-500">{{ $t->unit }}</span>@endif</div>
                                    @else
                                        <textarea name="{{ $name }}[value]" rows="2" class="input" placeholder="Result">{{ old("results.{$i->id}.value", $i->result_value) }}</textarea>
                                        <label class="mt-1.5 flex items-center gap-2 text-xs text-slate-600"><input type="hidden" name="{{ $name }}[abnormal]" value="0"><input type="checkbox" name="{{ $name }}[abnormal]" value="1" @checked($i->flag === 'abnormal') class="h-4 w-4 rounded border-slate-300 text-brand-600"> Mark as abnormal</label>
                                    @endif
                                    <input type="text" name="{{ $name }}[comment]" value="{{ old("results.{$i->id}.comment", $i->comment) }}" class="input mt-2 !py-1.5 text-sm" placeholder="Comment (optional)" maxlength="500">
                                    @error("results.{$i->id}.value")<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                                @elseif($i->resulted_at)
                                    <p class="text-lg font-bold tabular-nums text-slate-900">{{ $i->result_value }} <span class="text-sm font-medium text-slate-500">{{ $t->unit }}</span></p>
                                    @if($i->comment)<p class="text-xs text-slate-500">{{ $i->comment }}</p>@endif
                                @else
                                    <p class="text-sm text-slate-400">No result yet</p>
                                @endif
                                @if($i->flag && $canResult && $i->resulted_at)<div class="mt-2"><x-badge :tone="$flagTone[$i->flag] ?? 'slate'" dot>{{ ucfirst($i->flag) }}</x-badge></div>@endif
                            </div>
                            @if($i->flag && ! $canResult)<div class="md:col-start-2"><x-badge :tone="$flagTone[$i->flag] ?? 'slate'" dot>{{ ucfirst($i->flag) }}</x-badge></div>@endif
                        </div>
                    @endforeach
                </div>
                @if($canResult)
                    <div class="flex justify-end border-t border-slate-100 p-4"><x-btn type="submit" icon="save">Save results</x-btn></div>
                @endif
            </x-card>
        </form>
    </div>

    <div class="space-y-6">
        <x-section title="Request" icon="clipboard-list">
            <dl class="space-y-3 text-sm">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Clinical notes</dt><dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $lab->clinical_notes ?: 'None given' }}</dd></div>
                @if($lab->visit)<div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Visit</dt><dd class="mt-0.5"><a href="{{ route('visits.show', $lab->visit) }}" class="font-medium text-brand-600 hover:underline">{{ $lab->visit->visit_no }}</a></dd></div>@endif
                @if($lab->collected_at)<div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sample collected</dt><dd class="mt-0.5 text-slate-700">{{ $lab->collected_at->format('d M, H:i') }} · {{ $lab->collector?->name }}</dd></div>@endif
                @if($lab->completed_at)<div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Completed</dt><dd class="mt-0.5 text-slate-700">{{ $lab->completed_at->format('d M Y, H:i') }}</dd></div>@endif
            </dl>
        </x-section>
        @if($lab->status !== 'completed' && $lab->status !== 'cancelled' && (auth()->user()->can('lab.request') || $canResult))
            <x-card>
                <form method="POST" action="{{ route('lab.cancel', $lab) }}" class="space-y-3" data-confirm="Cancel this laboratory request?" data-confirm-label="Cancel request">
                    @csrf
                    <x-field label="Cancel this request" name="reason" placeholder="Reason, for example sample not collected" required/>
                    <x-btn type="submit" variant="ghost" icon="x" class="!text-red-600">Cancel request</x-btn>
                </form>
            </x-card>
        @endif
    </div>
</div>
@endsection
