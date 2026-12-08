@props(['variant' => 'primary', 'href' => null, 'icon' => null, 'type' => 'button', 'size' => 'md'])
@php
    $variants = [
        'primary' => 'bg-brand-600 text-white hover:bg-brand-700 focus:ring-brand-200 shadow-brand disabled:shadow-none',
        'secondary' => 'border border-slate-200 bg-white text-slate-700 shadow-[0_1px_2px_rgb(15_23_42/0.05)] hover:bg-slate-50 focus:ring-slate-100',
        'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-200 shadow-sm',
        'ghost' => 'text-slate-600 hover:bg-slate-100 focus:ring-slate-100',
        'soft' => 'bg-brand-50 text-brand-700 hover:bg-brand-100 focus:ring-brand-100',
        'success' => 'bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-200 shadow-sm',
    ];
    $sizes = ['md' => 'px-4 py-2.5 text-sm', 'sm' => 'px-3 py-1.5 text-[0.8125rem]', 'xs' => 'px-2.5 py-1 text-xs'];
    $cls = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl font-semibold transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-60 '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
    $iconCls = $size === 'md' ? 'h-4 w-4' : 'h-3.5 w-3.5';
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<x-icon :name="$icon" :class="$iconCls"/>@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<x-icon :name="$icon" :class="$iconCls"/>@endif{{ $slot }}</button>
@endif
