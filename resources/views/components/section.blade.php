@props(['title', 'subtitle' => null, 'icon' => null, 'padded' => true])
{{-- A card with a header row (title, subtitle, actions slot) --}}
<section {{ $attributes->merge(['class' => 'min-w-0 rounded-[var(--radius-card)] bg-white shadow-card']) }}>
    <header class="flex flex-wrap items-center justify-between gap-3 px-5 pt-5 sm:px-6 {{ $padded ? '' : 'pb-4 border-b border-slate-100' }}">
        <div class="flex items-center gap-3">
            @if($icon)
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" class="h-[1.1rem] w-[1.1rem]"/></span>
            @endif
            <div>
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                @if($subtitle)<p class="text-sm text-slate-500">{{ $subtitle }}</p>@endif
            </div>
        </div>
        @isset($actions)<div class="no-print flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </header>
    <div class="{{ $padded ? 'px-5 pb-5 pt-4 sm:px-6 sm:pb-6' : '' }}">{{ $slot }}</div>
</section>
