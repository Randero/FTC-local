@props(['name', 'title', 'wide' => false, 'icon' => null])
{{-- Open with: <button @click="$dispatch('open-modal', '{{ $name }}')">. Re-opens by itself when the form inside fails validation. --}}
<div x-data="{ open: {{ old('_modal') === $name && $errors->any() ? 'true' : 'false' }} }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="open = false"
     x-on:keydown.escape.window="open = false"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 flex items-end justify-center bg-black/55 p-0 backdrop-blur-[2px] sm:items-center sm:p-4"
     x-on:mousedown.self="open = false" aria-live="polite">
    <div role="dialog" aria-modal="true" x-show="open" x-transition.opacity.duration.150ms
         class="no-print flex max-h-[92vh] w-full flex-col rounded-t-3xl bg-white shadow-pop sm:rounded-3xl {{ $wide ? 'sm:max-w-2xl' : 'sm:max-w-md' }}">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <h3 class="flex items-center gap-2.5 text-base font-semibold text-slate-900">
                @if($icon)<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon :name="$icon" class="h-4 w-4"/></span>@endif
                {{ $title }}
            </h3>
            <button type="button" @click="open = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Close"><x-icon name="x" class="h-5 w-5"/></button>
        </div>
        <div class="overflow-y-auto px-5 py-4">{{ $slot }}</div>
        @isset($footer)<div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5">{{ $footer }}</div>@endisset
    </div>
</div>
