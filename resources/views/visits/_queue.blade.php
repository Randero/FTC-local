{{-- Queue panel: rendered inline and re-fetched by the live panel --}}
<section class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="hourglass" tone="amber" label="Waiting" :value="$stats['waiting']" :pulse="$stats['waiting'] > 0"/>
    <x-stat icon="thermometer" tone="blue" label="In triage" :value="$stats['triage']"/>
    <x-stat icon="stethoscope" tone="violet" label="With clinician" :value="$stats['clinician']"/>
    <x-stat icon="circle-check" tone="green" label="Completed today" :value="$stats['done']"/>
</section>

<x-card :padded="false">
    @if($visits->isEmpty())
        <x-empty icon="armchair" title="The waiting room is empty">Students appear here as soon as they are signed in.</x-empty>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($visits as $i => $v)
                @php
                    $mins = $v->waitingMinutes();
                    $hidden = $v->hiddenFrom($user);
                    $wait = $mins >= 60 ? 'text-red-600 font-semibold' : ($mins >= 30 ? 'text-amber-600 font-semibold' : 'text-slate-500');
                    $stripe = ['emergency' => 'bg-red-500', 'urgent' => 'bg-amber-500', 'routine' => 'bg-slate-300'][$v->priority];
                @endphp
                <div class="relative flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4 {{ $v->priority === 'emergency' ? 'bg-red-50/70' : '' }}">
                    <span class="absolute inset-y-0 left-0 w-1 {{ $stripe }}"></span>
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold tabular-nums text-slate-600">{{ $i + 1 }}</span>
                    <x-patient-chip :patient="$v->patient" :link="false" class="min-w-[12rem] flex-1"/>
                    <div class="min-w-[10rem] flex-1">
                        <p class="truncate text-sm font-medium text-slate-800">{{ $hidden ? 'Restricted visit' : $v->complaint }}</p>
                        <p class="truncate text-xs text-slate-500">{{ \App\Support\Lists::sentBy()[$v->sent_by] }} @if($v->sent_by_name) · {{ $v->sent_by_name }}@endif</p>
                    </div>
                    @if(in_array($v->patient_id, $frequent))<x-badge tone="amber" title="Frequent visitor this term">Frequent · {{ $counts[$v->patient_id] }}</x-badge>@endif
                    <x-badge :tone="\App\Support\Lists::tone($v->priority)" dot>{{ ucfirst($v->priority) }}</x-badge>
                    <x-badge :tone="\App\Support\Lists::tone($v->status)">{{ \App\Support\Lists::visitStatuses()[$v->status] }}</x-badge>
                    <div class="w-20 text-right text-sm tabular-nums {{ $wait }}">{{ $mins }} min<span class="block text-[0.65rem] font-normal text-slate-400">since {{ $v->arrived_at->format('H:i') }}</span></div>
                    <div class="flex items-center gap-2">
                        @if($v->status === 'waiting' && $user->can('visits.triage'))
                            <form method="POST" action="{{ route('visits.call', $v) }}">@csrf<x-btn type="submit" size="sm" icon="megaphone">Call in</x-btn></form>
                        @else
                            <x-btn :href="route('visits.show', $v)" size="sm" variant="soft" icon="arrow-right">Open</x-btn>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-card>
