@extends('layouts.guest')
@section('title', 'Sign in')

@section('content')
@php($school = \App\Models\School::query()->first())
<div class="grid min-h-screen bg-white lg:grid-cols-2">
    {{-- ---------- brand panel (large screens) ---------- --}}
    <aside class="relative hidden overflow-hidden bg-ink-900 text-white lg:flex lg:flex-col lg:items-center lg:justify-between lg:px-12 lg:py-10">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(60%_50%_at_50%_0%,rgb(42_120_214/0.38),transparent_70%),radial-gradient(50%_40%_at_50%_100%,rgb(14_165_233/0.22),transparent_70%)]"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.07] [background-image:radial-gradient(#fff_1px,transparent_1px)] [background-size:22px_22px]"></div>

        <div></div>
        <div class="relative flex w-full max-w-lg flex-col items-center text-center">
            <div class="rounded-[2.2rem] bg-white/10 p-2.5 shadow-[0_24px_60px_-12px_rgb(0_0_0/0.55)] ring-1 ring-white/15">
                <x-brand-mark large class="h-40 w-40 !rounded-[1.7rem] xl:h-48 xl:w-48"/>
            </div>
            @if($school?->name)
                <h1 class="font-serif mt-9 text-balance text-[2.1rem] font-semibold uppercase leading-[1.15] tracking-[0.06em] text-white xl:text-4xl">{{ $school->name }}</h1>
                @if($school->motto)<p class="font-serif mt-2 text-lg italic text-sky-200/90">“{{ $school->motto }}”</p>@endif
                <div class="mt-6 flex w-full max-w-xs items-center gap-3 text-[0.68rem] font-semibold uppercase tracking-[0.3em] text-sky-300"><span class="h-px flex-1 bg-white/20"></span>{{ \App\Support\Brand::name() }}<span class="h-px flex-1 bg-white/20"></span></div>
            @endif
            <h2 class="font-display mt-6 text-2xl font-semibold leading-[1.25] tracking-tight text-slate-100">
                Every student's health,
                <span class="block bg-gradient-to-r from-sky-300 to-cyan-200 bg-clip-text text-transparent">safe in one place.</span>
            </h2>
            <ul class="mt-9 grid w-full grid-cols-3 gap-3 text-xs text-slate-200">
                @foreach([['shield-check', 'Private, role-based access'], ['history', 'Full visit history and allergies'], ['scroll-text', 'Every action recorded']] as [$ic, $tx])
                    <li class="flex flex-col items-center gap-2.5 rounded-2xl border border-white/10 bg-white/[0.04] px-3 py-4 text-center leading-snug backdrop-blur-sm">
                        <x-icon :name="$ic" class="h-5 w-5 text-sky-300"/>{{ $tx }}
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="relative flex w-full items-center justify-between text-xs text-slate-400">
            <span>© {{ date('Y') }} {{ $school?->name ?? \App\Support\Brand::name() }}</span>
            <span>{{ \App\Support\Brand::name() }} · health records</span>
        </div>
    </aside>

    {{-- ---------- form ---------- --}}
    <main class="relative flex min-h-screen flex-col px-6 py-8 sm:px-12">
        <div class="flex items-center justify-end gap-3">
            <p class="hidden text-xs text-slate-500 sm:block sm:text-sm">Forgot your password? Ask the clinic administrator to reset it.</p>
            <x-theme-toggle/>
        </div>

        <div class="flex flex-1 items-center justify-center py-6 sm:py-10">
            <div class="rise w-full max-w-[26rem]">
                {{-- phones and tablets have no brand panel, so the logo leads --}}
                <div class="mb-7 flex flex-col items-center text-center lg:hidden">
                    <div class="rounded-[1.7rem] bg-ink-900 p-1.5 shadow-[0_18px_40px_-14px_rgb(11_58_115/0.55)] ring-1 ring-black/10">
                        <x-brand-mark large class="h-28 w-28 !rounded-[1.25rem]"/>
                    </div>
                    <h1 class="font-serif mt-5 text-balance text-2xl font-semibold uppercase leading-tight tracking-[0.05em] text-slate-900">{{ $school?->name ?? \App\Support\Brand::name() }}</h1>
                    @if($school?->motto)<p class="font-serif mt-1 text-sm italic text-slate-500">“{{ $school->motto }}”</p>@endif
                    <p class="mt-2 text-[0.68rem] font-semibold uppercase tracking-[0.28em] text-brand-600">{{ \App\Support\Brand::name() }}</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5" x-data="{ show: false }">
                    @csrf
                    <div class="text-center lg:text-left">
                        <p class="flex items-center justify-center gap-1.5 text-[0.7rem] font-semibold uppercase tracking-[0.14em] text-brand-600 lg:justify-start"><x-icon name="lock" class="h-3.5 w-3.5"/> Secure sign in</p>
                        <h2 class="font-display mt-3 text-[1.75rem] font-bold tracking-tight text-slate-900">Welcome back</h2>
                        <p class="mt-1.5 text-sm text-slate-500">Sign in to the clinic workspace to continue.</p>
                    </div>

                    @if(session('warning'))<x-alert tone="warning" icon="timer-reset">{{ session('warning') }}</x-alert>@endif
                    @if(session('error'))<x-alert tone="error">{{ session('error') }}</x-alert>@endif
                    @if(session('success'))<x-alert tone="success">{{ session('success') }}</x-alert>@endif
                    @error('email')<x-alert tone="error">{{ $message }}</x-alert>@enderror

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-800">Email address</span>
                        <span class="relative block">
                            <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-[1.1rem] w-[1.1rem] -translate-y-1/2 text-slate-400"/>
                            <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="you@school.com" class="input !py-3 !pl-11 shadow-[0_1px_2px_rgb(15_23_42/0.04)]">
                        </span>
                    </label>

                    <label class="block">
                        <span class="mb-1.5 block text-sm font-semibold text-slate-800">Password</span>
                        <span class="relative block">
                            <x-icon name="lock" class="pointer-events-none absolute left-3.5 top-1/2 h-[1.1rem] w-[1.1rem] -translate-y-1/2 text-slate-400"/>
                            <input :type="show ? 'text' : 'password'" name="password" autocomplete="current-password" required placeholder="Enter your password" class="input !py-3 !pl-11 !pr-11 shadow-[0_1px_2px_rgb(15_23_42/0.04)]">
                            <button type="button" @click="show = !show" class="absolute right-3 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 hover:text-slate-600" :aria-label="show ? 'Hide password' : 'Show password'">
                                <span x-show="!show"><x-icon name="eye" class="h-[1.1rem] w-[1.1rem]"/></span>
                                <span x-show="show" x-cloak><x-icon name="eye-off" class="h-[1.1rem] w-[1.1rem]"/></span>
                            </button>
                        </span>
                    </label>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 py-3 text-sm font-semibold text-white shadow-brand transition hover:bg-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-200 disabled:cursor-not-allowed disabled:opacity-60 disabled:shadow-none">
                        Sign in <x-icon name="arrow-right" class="h-4 w-4"/>
                    </button>

                    <div class="flex items-center gap-3 text-xs text-slate-400"><span class="h-px flex-1 bg-slate-200"></span>Confidentiality notice<span class="h-px flex-1 bg-slate-200"></span></div>

                    <p class="flex gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[0.78rem] leading-relaxed text-slate-500">
                        <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-brand-600"/>
                        <span>{{ $notice }}</span>
                    </p>
                </form>
            </div>
        </div>

        <ul class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-slate-400">
            <li class="flex items-center gap-1.5"><x-icon name="lock" class="h-3.5 w-3.5 text-brand-500"/> Encrypted sessions</li>
            <li class="flex items-center gap-1.5"><x-icon name="shield-check" class="h-3.5 w-3.5 text-brand-500"/> Role-based access</li>
            <li class="flex items-center gap-1.5"><x-icon name="history" class="h-3.5 w-3.5 text-brand-500"/> Activity recorded</li>
        </ul>
    </main>
</div>
@endsection
