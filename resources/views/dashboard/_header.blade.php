@php
    // skip titles so "Mrs Ngozi Okafor" is greeted as "Ngozi"
    $parts = preg_split('/\s+/', trim($user->name));
    $titles = ['mr', 'mrs', 'miss', 'ms', 'dr', 'prof', 'engr', 'pharm', 'sir', 'madam', 'alhaji', 'alhaja', 'chief'];
    $first = collect($parts)->first(fn ($p) => ! in_array(strtolower(rtrim($p, '.')), $titles)) ?? $parts[0];
@endphp
<header class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
    <div class="min-w-0">
        <p class="flex items-center gap-2 text-[0.72rem] font-semibold uppercase tracking-[0.14em] text-brand-600"><x-icon name="calendar-days" class="h-4 w-4"/> {{ now()->format('l, j F Y') }}</p>
        <h2 class="font-display mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-[2.15rem]">{{ $greeting }}, {{ $first }}</h2>
        <p class="mt-1.5 text-sm text-slate-500">{{ $subtitle ?? "Here's how the clinic is doing today." }}</p>
    </div>
    @if(isset($actions) && count($actions))
        <div class="flex flex-wrap items-center gap-2.5">
            @foreach($actions as $i => $a)
                <x-btn :href="$a['url']" :variant="$i === 0 ? 'primary' : 'secondary'" :icon="$a['icon']" :class="$i === 0 ? '' : 'order-first'">{{ $a['label'] }}</x-btn>
            @endforeach
        </div>
    @endif
</header>
