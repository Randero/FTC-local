@extends('layouts.app')
@section('title', $protocol->title)

@section('content')
<x-page-header :title="$protocol->title" :subtitle="$protocol->summary" :back="[route('protocols.index'), 'All protocols']">
    <x-btn variant="secondary" icon="printer" onclick="window.print()">Print</x-btn>
    @can('emergencies.manage')<x-btn :href="route('emergencies.create', ['type' => ['asthma' => 'asthma_attack', 'burns' => 'burn'][$protocol->slug] ?? str_replace('-', '_', $protocol->slug)])" variant="danger" icon="siren">Record this emergency</x-btn>@endcan
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
    <x-section title="What to do, in order" icon="list-ordered">
        <ol class="space-y-4">
            @foreach($protocol->steps as $i => $step)
                <li class="flex gap-4"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white shadow-brand">{{ $i + 1 }}</span><p class="pt-1.5 text-base leading-relaxed text-slate-800">{{ $step }}</p></li>
            @endforeach
        </ol>
    </x-section>
    <div class="space-y-6">
        <x-section title="Call the ambulance if" icon="siren">
            <ul class="space-y-2">@foreach($protocol->warning_signs ?? [] as $s)<li class="flex gap-2.5 rounded-xl bg-red-50 px-3.5 py-2.5 text-sm font-medium text-red-800"><x-icon name="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"/>{{ $s }}</li>@endforeach</ul>
        </x-section>
        <x-section title="Do not" icon="ban">
            <ul class="space-y-2">@foreach($protocol->do_not ?? [] as $s)<li class="flex gap-2.5 rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm font-medium text-amber-800"><x-icon name="x" class="mt-0.5 h-4 w-4 shrink-0"/>{{ $s }}</li>@endforeach</ul>
        </x-section>
        <x-section title="Other protocols" icon="siren">
            <div class="flex flex-wrap gap-1.5">@foreach($all->where('id', '!=', $protocol->id) as $o)<a href="{{ route('protocols.show', $o) }}" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-700">{{ $o->title }}</a>@endforeach</div>
        </x-section>
    </div>
</div>
@endsection
