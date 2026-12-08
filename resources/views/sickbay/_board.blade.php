<section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="bed-double" tone="violet" label="Beds occupied" :value="$stats['occupied'].' / '.$stats['beds']"/>
    <x-stat icon="bed-single" tone="green" label="Beds free" :value="$stats['beds'] - $stats['occupied']"/>
    <x-stat icon="hourglass" tone="amber" label="Over {{ $hours }} hours" :value="$stats['long']" hint="Review or discharge" :pulse="$stats['long'] > 0"/>
    <x-stat icon="armchair" tone="blue" label="Admitted, no bed" :value="$stats['unbedded']"/>
</section>

@if($unbedded->isNotEmpty())
    <x-alert tone="warning" title="Admitted without a bed" class="mb-5">@foreach($unbedded as $a)<a href="{{ route('sickbay.show', $a) }}" class="mr-3 font-semibold underline">{{ $a->patient->full_name }}</a>@endforeach</x-alert>
@endif

<div class="space-y-6">
    @foreach($wards as $ward)
        <x-card>
            <div class="mb-4 flex items-center justify-between">
                <h3 class="flex items-center gap-2.5 text-base font-semibold text-slate-900"><span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $ward->gender === 'female' ? 'bg-rose-50 text-rose-600' : ($ward->gender === 'male' ? 'bg-brand-50 text-brand-600' : 'bg-violet-50 text-violet-600') }}"><x-icon name="bed-double" class="h-[1.1rem] w-[1.1rem]"/></span>{{ $ward->name }}</h3>
                <span class="text-sm text-slate-500">{{ $ward->beds->filter(fn ($b) => $b->currentAdmission)->count() }} of {{ $ward->beds->count() }} occupied</span>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                @foreach($ward->beds as $bed)
                    @php($a = $bed->currentAdmission)
                    @if($a)
                        @php($due = $a->nextObservationDue())
                        @php($overdue = $due && $due->isPast())
                        <a href="{{ route('sickbay.show', $a) }}" class="group block rounded-2xl border p-4 transition hover:-translate-y-0.5 hover:shadow-pop {{ $a->isLongStay() ? 'border-amber-300 bg-amber-50/50' : 'border-violet-200 bg-violet-50/40' }}">
                            <div class="mb-3 flex items-center justify-between"><span class="rounded-lg bg-white px-2 py-0.5 font-mono text-xs font-bold text-slate-700 shadow-card">{{ $bed->label }}</span>
                                @if($a->isLongStay())<x-badge tone="amber">Over {{ $hours }} h</x-badge>@endif</div>
                            <x-patient-chip :patient="$a->patient" :link="false"/>
                            <p class="mt-2 line-clamp-2 text-xs text-slate-600">{{ $a->reason }}</p>
                            <div class="mt-3 flex items-center justify-between text-xs"><span class="text-slate-500">{{ $a->lengthLabel() }}</span>
                                <span class="font-semibold {{ $overdue ? 'text-red-600' : 'text-slate-500' }}">{{ $overdue ? 'Obs overdue' : 'Obs '.$due?->format('H:i') }}</span></div>
                        </a>
                    @else
                        <a href="{{ route('sickbay.admit', ['bed' => $bed->id]) }}" class="flex min-h-[8.5rem] flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed border-slate-200 p-4 text-slate-400 transition hover:border-brand-300 hover:bg-brand-50/50 hover:text-brand-600">
                            <span class="rounded-lg bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold text-slate-500">{{ $bed->label }}</span><x-icon name="plus" class="h-5 w-5"/><span class="text-xs font-medium">Free</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </x-card>
    @endforeach
    @if($wards->isEmpty())<x-card><x-empty icon="bed-double" title="No wards set up">Add wards and beds under Administration › School and clinic settings.</x-empty></x-card>@endif
</div>
