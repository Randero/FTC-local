@props(['title', 'subtitle' => null, 'eyebrow' => null, 'back' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
    <div class="min-w-0">
        @if($back)
            <a href="{{ $back[0] }}" class="no-print mb-1.5 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-brand-600"><x-icon name="arrow-left" class="h-3.5 w-3.5"/> {{ $back[1] }}</a>
        @endif
        @if($eyebrow)<p class="mb-1 text-[0.72rem] font-semibold uppercase tracking-[0.14em] text-brand-600">{{ $eyebrow }}</p>@endif
        <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 sm:text-[1.7rem]">{{ $title }}</h2>
        @if($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endif
    </div>
    @if(trim((string) $slot) !== '')<div class="no-print flex flex-wrap items-center gap-2">{{ $slot }}</div>@endif
</div>
