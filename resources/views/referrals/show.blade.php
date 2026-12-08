@extends('layouts.app')
@section('title', $referral->referral_no)

@section('content')
@php($r = $referral)
<x-page-header :title="'Referral '.$r->referral_no" :subtitle="$patient->full_name.' to '.$r->hospital->name" :back="[route('referrals.index'), 'All referrals']">
    <x-badge :tone="\App\Support\Lists::tone($r->urgency)" dot class="!px-3 !py-1 !text-sm">{{ ucfirst($r->urgency) }}</x-badge>
    <x-btn :href="route('referrals.letter', $r)" icon="printer">Print referral letter</x-btn>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
    <div class="space-y-6">
        <x-section title="What the hospital was told" icon="notebook-pen">
            <dl class="space-y-4 text-sm">
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Reason</dt><dd class="mt-0.5 text-slate-800">{{ $r->reason }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Findings</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $r->findings ?: '–' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Treatment already given</dt><dd class="mt-0.5 whitespace-pre-line text-slate-800">{{ $r->treatment_given ?: '–' }}</dd></div>
            </dl>
        </x-section>

        <x-section title="Hospital result" icon="clipboard-check" subtitle="Record what happened and attach the hospital's report when it comes back">
            @if($canResult)
            <form method="POST" action="{{ route('referrals.update', $r) }}" enctype="multipart/form-data" class="space-y-4">@csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2"><x-field label="Status" name="status" type="select" :options="\App\Support\Lists::referralStatuses()" :value="$r->status" required/>
                    <x-field label="Returned to school on" name="returned_on" type="date" :value="$r->returned_on?->format('Y-m-d')"/></div>
                <div class="grid gap-4 sm:grid-cols-2"><x-field label="Hospital diagnosis" name="hospital_diagnosis" type="textarea" :rows="2" :value="$r->hospital_diagnosis"/><x-field label="Hospital treatment" name="hospital_treatment" type="textarea" :rows="2" :value="$r->hospital_treatment"/></div>
                <div class="grid gap-4 sm:grid-cols-2"><x-field label="Admitted on" name="admitted_on" type="date" :value="$r->admitted_on?->format('Y-m-d')"/><x-field label="Discharged on" name="discharged_on" type="date" :value="$r->discharged_on?->format('Y-m-d')"/></div>
                <x-field label="Follow-up instructions from the hospital" name="follow_up_instructions" type="textarea" :rows="2" :value="$r->follow_up_instructions"/>
                <x-field label="Attach the returned report" name="report" type="file" accept=".pdf,image/*,.doc,.docx"/>
                @unless($r->parent_notified)<x-field label="Parent or guardian has now been told" name="parent_notified" type="checkbox"/>@endunless
                <x-btn type="submit" icon="save">Save result</x-btn>
            </form>
            @else
                <p class="text-sm text-slate-700">{{ $r->hospital_diagnosis ?: 'No result recorded yet.' }}</p>
            @endif
            @if($reports->isNotEmpty())
                <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-100">@foreach($reports as $d)<li class="flex items-center gap-3 py-2.5"><x-icon name="file-text" class="h-5 w-5 text-brand-500"/><a href="{{ route('patients.attachments.show', $d) }}" target="_blank" class="flex-1 truncate text-sm font-medium text-slate-800 hover:text-brand-600">{{ $d->title }}</a><span class="text-xs text-slate-500">{{ $d->created_at->format('d M Y') }}</span></li>@endforeach</ul>
            @endif
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Status" icon="route">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><x-badge :tone="in_array($r->status, ['returned', 'closed']) ? 'green' : 'amber'">{{ \App\Support\Lists::referralStatuses()[$r->status] }}</x-badge></dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Referred</dt><dd class="font-medium text-slate-800">{{ $r->referred_at->format('d M Y, H:i') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">By</dt><dd class="font-medium text-slate-800">{{ $r->referrer?->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Transport</dt><dd class="font-medium text-slate-800">{{ $r->transport ? \App\Support\Lists::transports()[$r->transport] : '–' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Escort</dt><dd class="font-medium text-slate-800">{{ $r->escort?->name ?? $r->escort_name ?? '–' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Departed</dt><dd class="font-medium text-slate-800">{{ $r->departed_at?->format('H:i') ?? '–' }}</dd></div>
            </dl>
        </x-section>
        <x-section title="Parent notified" icon="phone-call">
            @if($r->parent_notified)<p class="flex items-center gap-2 text-sm font-medium text-emerald-700"><x-icon name="circle-check" class="h-5 w-5"/> Yes · {{ $r->parent_notified_at?->format('d M, H:i') }} by {{ $r->parentNotifier?->name }}</p><p class="mt-1 text-sm text-slate-600">{{ $r->parent_notified_how }}</p>
            @else<x-alert tone="warning">The parent has not been recorded as told.</x-alert>@endif
            @foreach($patient->guardians->take(2) as $g)<p class="mt-2 text-sm"><b class="text-slate-800">{{ $g->name }}</b> ({{ $g->relationship }}) @if($g->phone)<a href="tel:{{ $g->dialNumber() }}" class="link">{{ $g->phone }}</a>@endif</p>@endforeach
        </x-section>
        <x-section title="Hospital" icon="hospital">
            <p class="text-sm font-semibold text-slate-800">{{ $r->hospital->name }}</p><p class="text-sm text-slate-600">{{ $r->hospital->address }}</p>
            @if($r->hospital->phone)<a href="tel:{{ $r->hospital->phone }}" class="link text-sm">{{ $r->hospital->phone }}</a>@endif
        </x-section>
    </div>
</div>
@endsection
