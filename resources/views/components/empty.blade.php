@props(['icon' => 'inbox', 'title' => 'Nothing here yet'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-2 px-6 py-12 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><x-icon :name="$icon" class="h-6 w-6"/></span>
    <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
    @if(trim((string) $slot) !== '')<div class="max-w-sm text-sm text-slate-500">{{ $slot }}</div>@endif
</div>
