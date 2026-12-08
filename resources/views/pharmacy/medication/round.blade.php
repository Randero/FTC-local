@extends('layouts.app')
@section('title', 'Medication round')

@section('content')
<x-page-header title="Medication round" subtitle="Supervised doses for boarders and sick bay patients. Log each dose as given, missed or refused." x-data>
    <form method="GET" class="flex items-center gap-2"><input type="date" name="date" value="{{ $date }}" class="input !w-44 !py-2" onchange="this.form.submit()"></form>
    <x-btn icon="plus" @click="$dispatch('open-modal', 'new-schedule')">New schedule</x-btn>
</x-page-header>

<section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="clock" tone="amber" label="Still to give" :value="$stats['pending']" :pulse="$stats['overdue'] > 0"/>
    <x-stat icon="alarm-clock" tone="red" label="Overdue" :value="$stats['overdue']" hint="More than 30 minutes late"/>
    <x-stat icon="circle-check" tone="green" label="Given" :value="$stats['given']"/>
    <x-stat icon="circle-x" tone="rose" label="Missed or refused" :value="$stats['missed']"/>
</section>

<div class="grid gap-6 xl:grid-cols-[1.7fr_1fr]" x-data="{ dose: {}, status: 'given' }">
    <div class="space-y-4">
        @forelse($groups as $time => $doses)
            <x-card :padded="false">
                <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-3"><span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="clock" class="h-4 w-4"/></span><h3 class="font-display text-lg font-bold tabular-nums text-slate-900">{{ $time }}</h3><span class="text-sm text-slate-500">{{ $doses->count() }} dose{{ $doses->count() > 1 ? 's' : '' }}</span></div>
                <ul class="divide-y divide-slate-100">
                    @foreach($doses as $d)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 {{ $d->isOverdue() ? 'bg-red-50/60' : '' }}">
                            <x-patient-chip :patient="$d->patient" class="min-w-[13rem] flex-1"/>
                            <div class="min-w-[11rem] flex-1"><p class="text-sm font-semibold text-slate-800">{{ $d->schedule->drug_name }}</p><p class="text-xs text-slate-500">{{ $d->schedule->dose }} · {{ $d->schedule->route }}@if($d->schedule->source === 'home') · <span class="font-semibold text-violet-600">from home</span>@endif</p></div>
                            @if($d->status === 'pending')
                                @if($d->isOverdue())<x-badge tone="red" dot>Overdue</x-badge>@endif
                                <div class="flex gap-1.5">
                                    <form method="POST" action="{{ route('medication.record', $d) }}">@csrf<input type="hidden" name="status" value="given"><x-btn type="submit" size="sm" variant="success" icon="check">Given</x-btn></form>
                                    <x-btn size="sm" variant="secondary" @click="dose = { id: {{ $d->id }}, name: @js($d->patient->first_name.': '.$d->schedule->drug_name) }; $dispatch('open-modal', 'not-given')">Not given</x-btn>
                                </div>
                            @else
                                <x-badge :tone="\App\Support\Lists::tone($d->status)" dot>{{ ucfirst($d->status) }}</x-badge>
                                <span class="text-xs text-slate-500">{{ $d->administered_at?->format('H:i') }} · {{ $d->giver?->name }}@if($d->note) · {{ $d->note }}@endif</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @empty
            <x-card><x-empty icon="pill" title="No doses scheduled for this day">Create a schedule for a boarder or a sick bay patient, or tick “Supervised doses” when dispensing.</x-empty></x-card>
        @endforelse
    </div>

    <div class="space-y-6">
        <x-section title="Active schedules" icon="calendar-range" :padded="false">
            @if($schedules->isEmpty())<x-empty icon="calendar-range" title="No active schedules"/>@else
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach($schedules as $s)
                    <li class="flex items-center gap-3 px-5 py-3"><div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $s->patient->full_name }}</p><p class="truncate text-xs text-slate-500">{{ $s->drug_name }} · {{ implode(', ', $s->times) }} · until {{ $s->ends_on->format('d M') }}</p></div>
                        <form method="POST" action="{{ route('medication.schedules.stop', $s) }}" data-confirm="Stop this schedule? Future doses are removed." data-confirm-label="Stop schedule">@csrf<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Stop"><x-icon name="circle-stop" class="h-4 w-4"/></button></form></li>
                @endforeach
            </ul>@endif
        </x-section>
    </div>

    <x-modal name="not-given" title="Dose not given" icon="circle-x">
        <form method="POST" :action="'{{ url('medication/doses') }}/' + dose.id" class="space-y-4">@csrf <input type="hidden" name="_modal" value="not-given">
            <p class="text-sm font-medium text-slate-700" x-text="dose.name"></p>
            <x-field label="What happened" name="status" type="select" :options="['missed' => 'Missed', 'refused' => 'Student refused']" required/>
            <x-field label="Reason" name="note" required placeholder="Required"/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
        </form>
    </x-modal>
</div>

<x-modal name="new-schedule" title="New medication schedule" icon="calendar-plus" wide>
    <form method="POST" action="{{ route('medication.schedules.store') }}" class="space-y-4" x-data="{ times: '{{ old('times', '08:00, 20:00') }}' }">
        @csrf <input type="hidden" name="_modal" value="new-schedule">
        <x-patient-picker :prefill="$prefill" :autofocus="false" :all="false"/>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Medicine" name="drug_name" :value="$prefillDrug" list="drug-list" required placeholder="Choose or type"/>
            <datalist id="drug-list">@foreach($drugs as $d)<option value="{{ $d }}">@endforeach</datalist>
            <x-field label="Dose" name="dose" required placeholder="1 tablet, 5 mL"/>
            <x-field label="Route" name="route" type="select" :options="\App\Support\Lists::routes()" value="oral" required/>
            <x-field label="Source" name="source" type="select" :options="['clinic' => 'Dispensed by the clinic', 'home' => 'Brought from home']" :value="$prefillSource" required/>
        </div>
        <div>
            <x-field label="Dose times (24-hour, comma separated)" name="times" x-model="times" required/>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">@foreach(['08:00' => 'Once daily', '08:00, 20:00' => 'Twice daily', '08:00, 14:00, 20:00' => 'Three times', '06:00, 12:00, 18:00, 22:00' => 'Four times', '21:00' => 'At night'] as $t => $l)<button type="button" @click="times = '{{ $t }}'" class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ $l }}</button>@endforeach</div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2"><x-field label="Starts" name="starts_on" type="date" :value="today()->toDateString()" required/><x-field label="Last day" name="ends_on" type="date" :value="today()->addDays(4)->toDateString()" required/></div>
        <x-field label="Instructions" name="instructions" placeholder="After food, observe swallowing…"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Create schedule</x-btn></div>
    </form>
</x-modal>
@if($prefill)<div x-data x-init="$nextTick(() => $dispatch('open-modal', 'new-schedule'))"></div>@endif
@endsection
