@extends('layouts.app')
@section('title', 'New referral')

@section('content')
<x-page-header title="Refer to hospital" subtitle="The letter on the school letterhead is printed from this record." :back="$visit ? [route('visits.show', $visit), 'Back to the visit'] : [route('referrals.index'), 'All referrals']"/>

<form method="POST" action="{{ route('referrals.store') }}" class="grid gap-6 xl:grid-cols-[1.4fr_1fr]" x-data="{ hospital: '{{ old('hospital_id') }}', notified: {{ old('parent_notified') ? 'true' : 'false' }}, transport: '{{ old('transport', '') }}' }">
    @csrf <input type="hidden" name="visit_id" value="{{ $visit?->id ?? old('visit_id') }}">
    <div class="space-y-6">
        <x-section title="Student" icon="user-search"><x-patient-picker :prefill="$prefill" :autofocus="! $prefill"/></x-section>

        <x-section title="Clinical summary for the receiving doctor" icon="notebook-pen">
            <div class="space-y-4">
                <x-field label="Reason for referral" name="reason" type="textarea" :rows="2" :value="$reason" required/>
                <x-field label="Findings" name="findings" type="textarea" :rows="4" :value="$findings" placeholder="Examination findings, vital signs, test results"/>
                <x-field label="Treatment already given" name="treatment_given" type="textarea" :rows="3" :value="$given" placeholder="Drugs, doses and times"/>
            </div>
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Where to" icon="hospital">
            <div class="space-y-2.5">
                @forelse($hospitals as $h)
                    <label class="block cursor-pointer"><input type="radio" name="hospital_id" value="{{ $h->id }}" x-model="hospital" class="peer sr-only" required @checked(old('hospital_id') == $h->id)>
                        <span class="block rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:ring-4 peer-checked:ring-brand-100">
                            <span class="flex items-center justify-between"><b class="text-sm text-slate-800">{{ $h->name }}</b>@if($h->distance_km)<span class="text-xs text-slate-500">{{ $h->distance_km }} km</span>@endif</span>
                            <span class="block text-xs text-slate-500">{{ $h->specialties }}</span>@if($h->phone)<span class="block text-xs text-slate-500">{{ $h->phone }}</span>@endif</span></label>
                @empty
                    <x-alert tone="warning">No hospital in the directory. <a class="font-semibold underline" href="{{ route('hospitals.index') }}">Add one first.</a></x-alert>
                @endforelse
            </div>
            @error('hospital_id')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </x-section>

        <x-section title="Urgency and transport" icon="truck">
            <div class="space-y-4">
                <x-field label="Urgency" name="urgency" type="select" :options="['routine' => 'Routine', 'urgent' => 'Urgent', 'emergency' => 'Emergency']" :value="$visit?->priority === 'emergency' ? 'emergency' : 'urgent'" required/>
                <x-field label="Transport" name="transport" type="select" :options="\App\Support\Lists::transports()" optionsPlaceholder="Choose…" x-model="transport"/>
                <x-field label="Escort (staff who goes with the student)" name="escort_user_id" type="select" :options="$staff" optionsPlaceholder="Choose staff…"/>
                <x-field label="…or escort name" name="escort_name" placeholder="If not on the staff list"/>
                <x-field label="Time of departure" name="departed_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')"/>
            </div>
        </x-section>

        <x-section title="Parent notification" icon="phone-call">
            <x-field label="Parent or guardian has been told" name="parent_notified" type="checkbox" x-model="notified" hint="Required before a non-emergency referral leaves the school"/>
            <div x-show="notified" x-cloak class="mt-3"><x-field label="How, and who was spoken to" name="parent_notified_how" placeholder="Phone call to Mrs Okafor, 14:20"/></div>
        </x-section>

        <x-btn type="submit" icon="send" class="w-full !py-3">Create referral</x-btn>
    </div>
</form>
@endsection
