@props(['padded' => true])
<section {{ $attributes->merge(['class' => 'min-w-0 rounded-[var(--radius-card)] bg-white shadow-card '.($padded ? 'p-5 sm:p-6' : '')]) }}>{{ $slot }}</section>
