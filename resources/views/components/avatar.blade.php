@props(['patient' => null, 'user' => null, 'size' => 'h-10 w-10', 'text' => 'text-sm'])
@php
    $tints = ['bg-brand-100 text-brand-700', 'bg-emerald-100 text-emerald-700', 'bg-violet-100 text-violet-700', 'bg-amber-100 text-amber-700', 'bg-rose-50 text-rose-600', 'bg-teal-50 text-teal-700'];
    $subject = $patient ?? $user;
    $initials = $patient ? $patient->initials : ($user?->initials() ?? '?');
    $tint = $tints[($subject?->id ?? 0) % count($tints)];
    $photo = $patient?->photoUrl();
@endphp
@if($photo)
    <img src="{{ $photo }}" alt="" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-2 ring-white"]) }}>
@else
    <span {{ $attributes->merge(['class' => "$size $text $tint flex shrink-0 items-center justify-center rounded-full font-semibold"]) }}>{{ $initials }}</span>
@endif
