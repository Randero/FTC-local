@props(['label', 'value', 'icon' => 'activity', 'tone' => 'blue', 'hint' => null, 'href' => null, 'pulse' => false])
@php
    $tones = [
        'blue' => 'bg-brand-50 text-brand-600', 'green' => 'bg-emerald-50 text-emerald-600', 'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600', 'red' => 'bg-red-50 text-red-600', 'violet' => 'bg-violet-50 text-violet-600', 'teal' => 'bg-teal-50 text-teal-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group flex items-start gap-4 rounded-[var(--radius-card)] bg-white p-5 shadow-card transition '.($href ? 'hover:-translate-y-0.5 hover:shadow-pop' : '')]) }}>
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['blue'] }} {{ $pulse ? 'pulse-ring' : '' }}"><x-icon :name="$icon" class="h-[1.3rem] w-[1.3rem]"/></span>
    <div class="min-w-0 flex-1">
        <p class="text-[0.8rem] font-medium text-slate-500">{{ $label }}</p>
        <p class="mt-0.5 font-display text-[1.75rem] font-bold leading-tight tracking-tight text-slate-900 tabular-nums">{{ $value }}</p>
        @if($hint)<p class="mt-0.5 truncate text-xs text-slate-500">{{ $hint }}</p>@endif
    </div>
</{{ $tag }}>
