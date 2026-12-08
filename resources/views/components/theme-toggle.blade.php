{{-- Dark is the default. The choice is remembered on this computer. --}}
<button type="button" @click="$store.theme.toggle()" class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-[0_1px_2px_rgb(15_23_42/0.05)] transition hover:bg-slate-50 hover:text-slate-900"
        :aria-label="$store.theme.mode === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'" :title="$store.theme.mode === 'dark' ? 'Light mode' : 'Dark mode'">
    <span x-show="$store.theme.mode === 'dark'" x-cloak><x-icon name="sun" class="h-[1.1rem] w-[1.1rem]"/></span>
    <span x-show="$store.theme.mode !== 'dark'"><x-icon name="moon" class="h-[1.1rem] w-[1.1rem]"/></span>
</button>
