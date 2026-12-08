@props(['tone' => 'slate', 'dot' => false])
@php
    $tones = [
        'slate' => 'bg-slate-100 text-slate-600', 'green' => 'bg-emerald-50 text-emerald-700', 'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-red-50 text-red-700', 'blue' => 'bg-brand-50 text-brand-700', 'violet' => 'bg-violet-50 text-violet-700', 'teal' => 'bg-teal-50 text-teal-700',
    ];
    $dots = ['slate' => 'bg-slate-400', 'green' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'red' => 'bg-red-500', 'blue' => 'bg-brand-500', 'violet' => 'bg-violet-500', 'teal' => 'bg-teal-500'];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium '.($tones[$tone] ?? $tones['slate'])]) }}>@if($dot)<span class="h-1.5 w-1.5 rounded-full {{ $dots[$tone] ?? $dots['slate'] }}"></span>@endif{{ $slot }}</span>
