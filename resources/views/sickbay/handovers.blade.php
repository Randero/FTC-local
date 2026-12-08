@extends('layouts.app')
@section('title', 'Shift handover')

@section('content')
<x-page-header title="Shift handover" subtitle="Leave notes for the next shift: who needs watching, what is pending, what to do first." :back="[route('sickbay.index'), 'Bed board']"/>

<div class="grid gap-6 xl:grid-cols-[1fr_1.2fr]" x-data="{ notes: @js(old('notes', "Currently in the sick bay:\n".$suggested)) }">
    <div class="space-y-6">
        <x-section title="Write a handover" icon="repeat-2">
            <form method="POST" action="{{ route('handovers.store') }}" class="space-y-4">@csrf
                <x-field label="Shift handing over" name="shift" type="select" :options="['day' => 'Day shift ending', 'night' => 'Night shift ending']" :value="$shift" required/>
                <div><label class="mb-1.5 block text-sm font-medium text-slate-700">Notes<span class="ml-0.5 text-red-500">*</span></label><textarea name="notes" x-model="notes" rows="8" class="input" required></textarea>
                    <p class="mt-1 text-xs text-slate-500">Pre-filled with the students currently admitted. Edit and add detail.</p></div>
                <x-field label="Pending tasks" name="pending_tasks" type="textarea" :rows="3" placeholder="Obs due at 02:00, repeat malaria test at 06:00…"/>
                <x-btn type="submit" icon="send">Save handover</x-btn>
            </form>
        </x-section>
        <x-section title="In the sick bay now" icon="bed-double">
            @forelse($admitted as $a)<a href="{{ route('sickbay.show', $a) }}" class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 hover:bg-slate-50"><x-patient-chip :patient="$a->patient" :link="false" class="flex-1"/><span class="text-xs text-slate-500">{{ $a->bed?->label }} · {{ $a->lengthLabel() }}</span></a>@empty<p class="text-sm text-slate-500">Nobody admitted.</p>@endforelse
        </x-section>
    </div>

    <x-section title="Recent handovers" icon="history" :padded="false">
        <div class="mt-3 divide-y divide-slate-100">
            @forelse($handovers as $h)
                <article class="px-5 py-4 sm:px-6">
                    <header class="mb-2 flex flex-wrap items-center gap-2"><x-badge :tone="$h->shift === 'night' ? 'violet' : 'amber'"><x-icon :name="$h->shift === 'night' ? 'moon' : 'sun'" class="h-3 w-3"/> {{ ucfirst($h->shift) }} shift</x-badge><span class="text-sm font-semibold text-slate-800">{{ $h->author->name }}</span><span class="text-xs text-slate-500">{{ $h->handover_at->format('D d M, H:i') }}</span>
                        @if($h->acknowledged_at)<x-badge tone="green" dot class="ml-auto">Read by {{ $h->acknowledger->name }}</x-badge>@else<form method="POST" action="{{ route('handovers.acknowledge', $h) }}" class="ml-auto">@csrf<x-btn type="submit" size="xs" variant="soft" icon="check">Acknowledge</x-btn></form>@endif</header>
                    <p class="whitespace-pre-line text-sm text-slate-700">{{ $h->notes }}</p>
                    @if($h->pending_tasks)<p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800"><b>To do:</b> {{ $h->pending_tasks }}</p>@endif
                </article>
            @empty
                <x-empty icon="repeat-2" title="No handovers yet"/>
            @endforelse
        </div>
    </x-section>
</div>
@endsection
