@props(['spec', 'height' => 'h-64', 'empty' => 'No data for this period yet.'])
@php($has = collect($spec['datasets'] ?? [])->flatMap(fn ($d) => $d['data'])->sum() > 0)
@if($has)
    <div x-data="chart(@js($spec))" {{ $attributes->merge(['class' => "relative $height"]) }}><canvas x-ref="canvas"></canvas></div>
@else
    <div class="flex {{ $height }} items-center justify-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">{{ $empty }}</div>
@endif
