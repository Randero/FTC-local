@extends('layouts.app')
@section('title', 'Duty roster')

@section('content')
<x-page-header title="Duty roster" subtitle="Who is on duty in the clinic. Nurses and doctors can see the week at a glance.">
    <x-btn :href="route('roster.index', ['week' => $monday->copy()->subWeek()->format('Y-m-d')])" variant="secondary" icon="chevron-left">Previous</x-btn>
    <x-btn :href="route('roster.index')" variant="secondary">This week</x-btn>
    <x-btn :href="route('roster.index', ['week' => $monday->copy()->addWeek()->format('Y-m-d')])" variant="secondary">Next <x-icon name="chevron-right" class="h-4 w-4"/></x-btn>
</x-page-header>

<section class="mb-6">
    <x-card><div class="flex flex-wrap items-center gap-x-8 gap-y-3"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="user-check" class="h-5 w-5"/></span><div><p class="text-sm font-semibold text-slate-800">On duty today</p><p class="text-xs text-slate-500">{{ now()->format('l, d F') }}</p></div></div>
        @forelse($onDuty as $d)<div class="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2"><x-avatar :user="$d->user" class="h-8 w-8"/><div class="leading-tight"><p class="text-sm font-semibold text-slate-800">{{ $d->user->name }}</p><p class="text-xs text-slate-500">{{ $d->user->role?->name }} · {{ \App\Support\Lists::shifts()[$d->shift] }}</p></div></div>@empty<p class="text-sm text-amber-600">Nobody is rostered for today.</p>@endforelse</div></x-card>
</section>

<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4 2xl:grid-cols-7">
        @foreach($days as $day)
            @php($list = $duties->get($day->format('Y-m-d'), collect()))
            <div class="rounded-2xl bg-white p-3.5 shadow-card {{ $day->isToday() ? 'ring-2 ring-brand-400' : '' }}">
                <p class="mb-2 text-xs font-bold uppercase tracking-wide {{ $day->isToday() ? 'text-brand-600' : 'text-slate-400' }}">{{ $day->format('D') }} <span class="text-base text-slate-800">{{ $day->format('d') }}</span> <span class="font-medium">{{ $day->format('M') }}</span></p>
                @forelse($list as $d)
                    <div class="group mb-1.5 rounded-xl bg-slate-50 px-2.5 py-2"><div class="flex items-start justify-between gap-1"><p class="text-xs font-semibold text-slate-800">{{ $d->user->name }}</p>
                        <form method="POST" action="{{ route('roster.destroy', $d) }}">@csrf @method('DELETE')<button class="text-slate-300 opacity-0 transition group-hover:opacity-100 hover:text-red-600" aria-label="Remove"><x-icon name="x" class="h-3.5 w-3.5"/></button></form></div>
                        <p class="text-[0.7rem] text-slate-500">{{ \App\Support\Lists::shifts()[$d->shift] }}</p></div>
                @empty<p class="text-xs text-slate-300">No duty</p>@endforelse
            </div>
        @endforeach
    </div>

    <x-section title="Add duty" icon="calendar-plus">
        <form method="POST" action="{{ route('roster.store') }}" class="space-y-3">@csrf
            <x-field label="Staff" name="user_id" type="select" :options="$staff" optionsPlaceholder="Choose…" required/>
            <x-field label="Shift" name="shift" type="select" :options="\App\Support\Lists::shifts()" value="full" required/>
            <div class="grid grid-cols-2 gap-3"><x-field label="From" name="duty_date" type="date" :value="today()->format('Y-m-d')" required/><x-field label="To (optional)" name="to_date" type="date" hint="Repeat daily"/></div>
            <x-field label="Note" name="notes"/>
            <x-btn type="submit" icon="plus" class="w-full">Add to roster</x-btn>
        </form>
    </x-section>
</div>
@endsection
