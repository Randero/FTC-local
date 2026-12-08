@props(['tone' => 'info', 'icon' => null, 'title' => null])
@php
    $map = [
        'info' => ['border-brand-100 bg-brand-50 text-brand-800', 'info'],
        'success' => ['border-emerald-100 bg-emerald-50 text-emerald-800', 'circle-check'],
        'warning' => ['border-amber-100 bg-amber-50 text-amber-800', 'triangle-alert'],
        'error' => ['border-red-100 bg-red-50 text-red-700', 'circle-alert'],
        'danger' => ['border-red-200 bg-red-50 text-red-800', 'octagon-alert'],
    ];
    [$cls, $defaultIcon] = $map[$tone] ?? $map['info'];
@endphp
<div role="{{ in_array($tone, ['error', 'danger']) ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => "flex gap-3 rounded-xl border px-4 py-3 text-sm $cls"]) }}>
    <x-icon :name="$icon ?? $defaultIcon" class="mt-0.5 h-[1.1rem] w-[1.1rem]"/>
    <div class="min-w-0 flex-1">
        @if($title)<p class="font-semibold">{{ $title }}</p>@endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
</div>
