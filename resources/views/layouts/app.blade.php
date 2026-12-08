@php
    $user = auth()->user();
    $school = \App\Models\School::current();
    $menu = \App\Support\Menu::for($user);
    $idle = (int) \App\Support\Settings::get('idle_timeout_minutes', 30);
    $shortcuts = collect([
        'd' => ['dashboard', 'Dashboard'], 'q' => ['visits.queue', 'Visit queue'], 'n' => ['visits.create', 'Sign in a student'],
        'p' => ['patients.index', 'Patients'], 'r' => ['reports.index', 'Reports'], 's' => ['items.index', 'Stock overview'],
    ])->filter(fn ($v) => \Illuminate\Support\Facades\Route::has($v[0]) && collect($menu)->flatMap(fn ($m) => $m['children'] ?? [$m])->contains('route', $v[0]))
      ->map(fn ($v) => ['url' => route($v[0]), 'label' => $v[1]]);
@endphp
<!doctype html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1120">
    <title>{{ config('clinic.training') ? '[TRAINING] ' : '' }}@yield('title', 'Dashboard') · {{ $school->short_name ?: \App\Support\Brand::name() }}</title>
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>window.clinicShortcuts = @json($shortcuts);</script>
    @stack('head')
</head>
<body class="min-h-screen" x-data="{ sidebar: false, shortcuts: false }" x-on:show-shortcuts.window="shortcuts = true" x-on:keydown.escape.window="shortcuts = false">
@include('partials.training-badge')
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-brand-600 focus:px-3 focus:py-2 focus:text-white">Skip to content</a>

{{-- ============================================================ sidebar --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="no-print fixed inset-0 z-30 bg-black/50 backdrop-blur-[1px] lg:hidden" aria-hidden="true"></div>

<aside class="no-print fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200/80 bg-white transition-transform duration-200 lg:translate-x-0"
       :class="{ '!translate-x-0': sidebar }" aria-label="Main navigation">
    <div class="flex shrink-0 items-center justify-between px-5 pb-3 pt-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <x-brand-mark class="h-10 w-10 drop-shadow-sm"/>
            <div class="leading-tight">
                <p class="font-display max-w-[9.5rem] truncate text-[1.05rem] font-bold tracking-tight text-brand-700">{{ \App\Support\Brand::name() }}</p>
                <p class="max-w-[9.5rem] truncate text-[0.62rem] font-semibold uppercase tracking-[0.16em] text-slate-400">{{ $school->short_name ?: $school->name }}</p>
            </div>
        </a>
        <button @click="sidebar = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:hidden" aria-label="Close menu"><x-icon name="x" class="h-5 w-5"/></button>
    </div>

    <div class="mx-4 mb-2 flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2.5">
        <x-avatar :user="$user" class="h-9 w-9"/>
        <div class="min-w-0 flex-1 leading-tight">
            <p class="truncate text-[0.8125rem] font-semibold text-slate-800">{{ $user->name }}</p>
            <p class="truncate text-xs text-slate-500">{{ $user->role?->name ?? 'No role' }}</p>
        </div>
        <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500 ring-4 ring-emerald-500/15" title="Signed in"></span>
    </div>

    <nav class="scroll-thin flex-1 space-y-1 overflow-y-auto px-4 py-3">
        @foreach($menu as $entry)
            @if(isset($entry['children']))
                @php($contains = collect($entry['children'])->contains(fn ($c) => \App\Support\Menu::isActive($c)))
                <div x-data="{ open: {{ $contains ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-[0.8125rem] font-medium transition-colors {{ $contains ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-icon :name="$entry['icon']" class="h-[1.125rem] w-[1.125rem] {{ $contains ? 'text-brand-600' : 'text-slate-400' }}"/>
                        <span class="flex-1 text-left">{{ $entry['label'] }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4 text-slate-400 transition-transform" ::class="open && 'rotate-180'"/>
                    </button>
                    <div x-show="open" x-cloak class="ml-[1.45rem] mt-1 space-y-0.5 border-l border-slate-200 pl-3">
                        @foreach($entry['children'] as $child)
                            @php($active = \App\Support\Menu::isActive($child))
                            <a href="{{ $child['url'] }}" class="block rounded-lg px-3 py-1.5 text-[0.8125rem] transition-colors {{ $active ? 'bg-brand-600/10 font-semibold text-brand-700' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900' }}">{{ $child['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            @else
                @php($active = \App\Support\Menu::isActive($entry))
                <a href="{{ $entry['url'] }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-[0.8125rem] font-medium transition-colors {{ $active ? 'bg-brand-600 text-white shadow-brand' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <x-icon :name="$entry['icon']" class="h-[1.125rem] w-[1.125rem] {{ $active ? 'text-white' : 'text-slate-400' }}"/>
                    {{ $entry['label'] }}
                </a>
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-slate-200/80 px-5 py-3 text-[0.68rem] leading-snug text-slate-400">
        <p class="flex items-center gap-1.5"><x-icon name="lock" class="h-3 w-3 text-brand-500"/> Confidential health records</p>
        <p class="mt-0.5">Every action is recorded.</p>
    </div>
</aside>

{{-- ============================================================ main --}}
<div class="lg:pl-64">
    <header class="no-print sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200/70 bg-page/85 px-4 backdrop-blur-md sm:px-6">
        <button @click="sidebar = true" class="rounded-xl p-2 text-slate-600 hover:bg-white lg:hidden" aria-label="Open menu"><x-icon name="menu" class="h-5 w-5"/></button>

        <nav aria-label="Breadcrumb" class="flex min-w-0 flex-1 items-center gap-1.5 text-sm">
            <span class="hidden text-slate-400 sm:inline">Clinic</span>
            <x-icon name="chevron-right" class="hidden h-3.5 w-3.5 text-slate-300 sm:inline"/>
            <h1 class="truncate font-semibold text-slate-900">@yield('crumb', View::yieldContent('title', 'Dashboard'))</h1>
        </nav>

        {{-- global search --}}
        <div class="relative hidden w-full max-w-xs md:block" x-data="globalSearch({ url: '{{ route('search') }}', pages: @js(\App\Support\Menu::pages($user)) })" @click.outside="open = false">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/>
            <input x-ref="input" x-model="q" @input="search()" @focus="open = results.length > 0 || q.length > 0"
                   @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()" @keydown.escape="open = false; $refs.input.blur()"
                   placeholder="Search patients, pages…  ( / )" aria-label="Search" autocomplete="off"
                   class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-brand-400 focus:ring-4 focus:ring-brand-100">
            <div x-show="open" x-cloak class="absolute left-0 right-0 z-30 mt-2 max-h-96 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-pop md:w-[26rem]" role="listbox">
                <template x-if="results.length === 0"><p class="px-4 py-3 text-sm text-slate-500">No match for “<span x-text="q"></span>”.</p></template>
                <template x-for="(r, i) in results" :key="r.type + i + r.url">
                    <a :href="r.url" @mouseenter="active = i" class="flex items-center gap-3 px-4 py-2.5 text-sm" :class="i === active ? 'bg-brand-50' : ''">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-semibold" :class="r.type === 'patient' ? 'bg-brand-100 text-brand-700' : 'bg-slate-100 text-slate-500'" x-text="r.type === 'patient' ? r.initials : '→'"></span>
                        <span class="min-w-0 flex-1"><span class="block truncate font-medium text-slate-800" x-text="r.title"></span><span class="block truncate text-xs text-slate-500" x-text="r.subtitle"></span></span>
                        <span x-show="r.alert" class="rounded-full bg-red-600 px-1.5 py-0.5 text-[0.6rem] font-bold uppercase text-white">Alert</span>
                    </a>
                </template>
            </div>
        </div>

        {{-- notifications --}}
        @if($user->hasAnyPermission('alerts.view', 'pharmacy.view', 'visits.view', 'sickbay.manage', 'sickbay.status', 'pharmacy.dispense', 'medication.administer', 'backups.manage'))
        <div class="relative" x-data="alertsBell({ url: '{{ route('alerts') }}' })" @click.outside="open = false">
            <button @click="open = !open" class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-[0_1px_2px_rgb(15_23_42/0.05)] transition hover:bg-slate-50 hover:text-slate-900" aria-label="Notifications">
                <x-icon name="bell" class="h-[1.1rem] w-[1.1rem]"/>
                <span x-show="count > 0" x-cloak x-text="count > 99 ? '99+' : count" class="absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[0.65rem] font-bold text-white ring-2 ring-[var(--color-page)]"></span>
            </button>
            <div x-show="open" x-cloak class="absolute right-0 z-30 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-pop">
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><p class="text-sm font-semibold text-slate-800">Alerts</p><span class="text-xs text-slate-500" x-text="count ? count + ' open' : 'All clear'"></span></div>
                <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                    <template x-if="loaded && items.length === 0"><p class="px-4 py-8 text-center text-sm text-slate-500">Nothing needs attention right now.</p></template>
                    <template x-for="a in items" :key="a.key">
                        <a :href="a.url" class="flex gap-3 px-4 py-3 hover:bg-slate-50">
                            <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full" :class="{ 'bg-red-500': a.level === 'danger', 'bg-amber-500': a.level === 'warning', 'bg-brand-500': a.level === 'info' }"></span>
                            <span class="min-w-0"><span class="block text-sm font-medium text-slate-800" x-text="a.title"></span><span class="block truncate text-xs text-slate-500" x-text="a.detail"></span></span>
                        </a>
                    </template>
                </div>
            </div>
        </div>
        @endif

        <x-theme-toggle/>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button @click="open = !open" aria-haspopup="menu" :aria-expanded="open" class="flex items-center gap-2.5 rounded-xl py-1.5 pl-1.5 pr-2.5 hover:bg-white">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white shadow-brand">{{ $user->initials() }}</span>
                <span class="hidden text-left sm:block">
                    <span class="block text-[0.8125rem] font-semibold leading-tight text-slate-800">{{ $user->name }}</span>
                    <span class="block text-xs leading-tight text-slate-500">{{ $user->role?->name }}</span>
                </span>
                <x-icon name="chevron-down" class="h-4 w-4 text-slate-400"/>
            </button>
            <div x-show="open" x-cloak role="menu" class="absolute right-0 z-30 mt-2 w-60 overflow-hidden rounded-xl border border-slate-200 bg-white py-1.5 shadow-pop">
                <div class="border-b border-slate-100 px-4 pb-2.5 pt-1.5"><p class="truncate text-sm font-semibold text-slate-800">{{ $user->name }}</p><p class="truncate text-xs text-slate-500">{{ $user->email }}</p></div>
                <a href="{{ route('account.edit') }}" role="menuitem" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="key-round" class="h-4 w-4 text-slate-400"/> My account and password</a>
                <button type="button" @click="open = false; shortcuts = true" role="menuitem" class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="keyboard" class="h-4 w-4 text-slate-400"/> Keyboard shortcuts</button>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button role="menuitem" class="flex w-full items-center gap-2.5 px-4 py-2 text-sm text-red-600 hover:bg-red-50"><x-icon name="log-out" class="h-4 w-4"/> Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main id="main" class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="rise mx-auto max-w-[88rem]">
            @if(isset($patient) && $patient instanceof \App\Models\Patient)
                <x-patient-banner :patient="$patient"/>
            @endif

            @if($errors->any() && ! old('_modal'))
                <x-alert tone="error" title="Please check the form" class="mb-5">
                    <ul class="list-inside list-disc space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </x-alert>
            @endif

            @yield('content')
        </div>

        <footer class="no-print mx-auto mt-10 flex max-w-[88rem] flex-wrap items-center justify-between gap-2 border-t border-slate-200/70 pt-4 text-xs text-slate-400">
            <span class="flex items-center gap-1.5"><x-icon name="shield-check" class="h-3.5 w-3.5 text-brand-500"/> Confidential student health information · Nigeria Data Protection Act 2023</span>
            <span>{{ $school->name }}</span>
        </footer>
    </main>
</div>

{{-- ============================================================ overlays --}}
{{-- flash messages --}}
@php($flash = collect(['success', 'error', 'warning', 'info'])->mapWithKeys(fn ($k) => [$k => session($k)])->filter())
@if($flash->isNotEmpty())
    <div class="no-print fixed right-4 top-20 z-[60] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" x-data="{ show: true }" x-init="setTimeout(() => show = false, 6500)" x-show="show" x-transition.opacity>
        @foreach($flash as $tone => $message)
            <x-alert :tone="$tone === 'error' ? 'error' : $tone" class="bg-white shadow-pop">{{ $message }}</x-alert>
        @endforeach
    </div>
@endif

{{-- confirm dialog (forms with data-confirm) --}}
<div x-data x-show="$store.confirm.open" x-cloak class="no-print fixed inset-0 z-[70] flex items-center justify-center bg-black/55 p-4 backdrop-blur-[2px]" @keydown.escape.window="$store.confirm.cancel()">
    <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-pop" role="alertdialog" aria-modal="true">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full" :class="$store.confirm.tone === 'danger' ? 'bg-red-50 text-red-600' : 'bg-brand-50 text-brand-600'"><x-icon name="triangle-alert" class="h-5 w-5"/></span>
            <div><h3 class="text-base font-semibold text-slate-900">Are you sure?</h3><p class="mt-1 text-sm text-slate-600" x-text="$store.confirm.message"></p></div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" @click="$store.confirm.cancel()" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="button" @click="$store.confirm.accept()" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-white" :class="$store.confirm.tone === 'danger' ? 'bg-red-600 hover:bg-red-700' : 'bg-brand-600 hover:bg-brand-700'" x-text="$store.confirm.label"></button>
        </div>
    </div>
</div>

{{-- inactivity sign-out --}}
<div x-data="idleGuard({ minutes: {{ $idle }}, pingUrl: '{{ route('ping') }}' })" class="no-print">
    <form x-ref="logout" method="POST" action="{{ route('logout') }}" class="hidden">@csrf<input type="hidden" name="idle" value="1"></form>
    <div x-show="warn" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
        <div class="w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-pop">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600"><x-icon name="timer-reset" class="h-6 w-6"/></span>
            <h3 class="mt-4 text-base font-semibold text-slate-900">Still there?</h3>
            <p class="mt-1 text-sm text-slate-600">To protect student records you will be signed out in <b class="tabular-nums" x-text="left"></b> seconds.</p>
            <button type="button" @click="stay()" class="mt-5 w-full rounded-xl bg-brand-600 py-2.5 text-sm font-semibold text-white shadow-brand hover:bg-brand-700">Stay signed in</button>
        </div>
    </div>
</div>

{{-- keyboard shortcuts --}}
<div x-show="shortcuts" x-cloak class="no-print fixed inset-0 z-[75] flex items-center justify-center bg-black/55 p-4 backdrop-blur-[2px]" @mousedown.self="shortcuts = false">
    <div class="w-full max-w-md rounded-3xl bg-white shadow-pop">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Keyboard shortcuts</h3><button @click="shortcuts = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="Close"><x-icon name="x" class="h-5 w-5"/></button></div>
        <dl class="divide-y divide-slate-100 px-5 py-2 text-sm">
            <div class="flex items-center justify-between py-2.5"><dt class="text-slate-600">Search patients and pages</dt><dd><kbd class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600">/</kbd></dd></div>
            @foreach($shortcuts as $key => $s)
                <div class="flex items-center justify-between py-2.5"><dt class="text-slate-600">{{ $s['label'] }}</dt><dd><kbd class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600">Alt</kbd> + <kbd class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold uppercase text-slate-600">{{ $key }}</kbd></dd></div>
            @endforeach
            <div class="flex items-center justify-between py-2.5"><dt class="text-slate-600">Show this list</dt><dd><kbd class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-semibold text-slate-600">?</kbd></dd></div>
        </dl>
    </div>
</div>

@stack('scripts')
</body>
</html>
