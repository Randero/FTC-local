@extends('layouts.app')
@section('title', 'Sign in a student')

@section('content')
<x-page-header title="Sign in a student" subtitle="Record who arrived, why, and who sent them. They join the queue at once." :back="[route('visits.queue'), 'Visit queue']"/>

<form method="POST" action="{{ route('visits.store') }}" class="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1.35fr_1fr]"
      x-data="{ priority: '{{ old('priority', 'routine') }}', sentBy: '{{ old('sent_by', 'self') }}', back: false, complaint: @js(old('complaint', '')) }">
    @csrf
    <div class="space-y-6">
        <x-section title="Who is here?" icon="user-search">
            <x-patient-picker :prefill="$prefill" hint="Only active students and staff are listed."/>
        </x-section>

        <x-section title="Why have they come?" icon="message-square-text">
            <div class="space-y-4">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Main complaint<span class="ml-0.5 text-red-500">*</span></label>
                    <input name="complaint" x-model="complaint" list="complaints" required maxlength="255" autocomplete="off" placeholder="Choose a common complaint or type your own" class="input @error('complaint') !border-red-400 @enderror">
                    <datalist id="complaints">@foreach($complaints as $c)<option value="{{ $c }}">@endforeach</datalist>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach(['Fever', 'Headache', 'Abdominal pain', 'Cough', 'Wound / cut', 'Menstrual cramps', 'Vomiting', 'Body pains'] as $quick)
                            <button type="button" @click="complaint = '{{ $quick }}'" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">{{ $quick }}</button>
                        @endforeach
                    </div>
                    @error('complaint')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                </div>
                <x-field label="More detail" name="complaint_details" type="textarea" :rows="2" placeholder="How long, what happened, anything the teacher said…"/>
            </div>
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Priority" icon="siren">
            <input type="hidden" name="priority" :value="priority">
            <div class="grid gap-2">
                @foreach([['emergency', 'Emergency', 'Goes to the top at once', 'red'], ['urgent', 'Urgent', 'Seen before routine cases', 'amber'], ['routine', 'Routine', 'Seen in order of arrival', 'slate']] as [$k, $label, $hint, $tone])
                    <button type="button" @click="priority = '{{ $k }}'" class="flex items-center gap-3 rounded-xl border px-4 py-3 text-left transition"
                            :class="priority === '{{ $k }}' ? '{{ ['red' => 'border-red-400 bg-red-50 ring-4 ring-red-100', 'amber' => 'border-amber-400 bg-amber-50 ring-4 ring-amber-100', 'slate' => 'border-brand-400 bg-brand-50 ring-4 ring-brand-100'][$tone] }}' : 'border-slate-200 hover:bg-slate-50'">
                        <span class="flex h-5 w-5 items-center justify-center rounded-full border-2" :class="priority === '{{ $k }}' ? 'border-current' : 'border-slate-300'"><span class="h-2.5 w-2.5 rounded-full bg-current" x-show="priority === '{{ $k }}'"></span></span>
                        <span><span class="block text-sm font-semibold text-slate-800">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $hint }}</span></span>
                    </button>
                @endforeach
            </div>
        </x-section>

        <x-section title="Sent by" icon="send">
            <div class="space-y-4">
                <x-field label="Who sent the student?" name="sent_by" type="select" :options="\App\Support\Lists::sentBy()" value="self" x-model="sentBy" required/>
                <div x-show="sentBy !== 'self'" x-cloak><x-field label="Name of teacher / house master" name="sent_by_name"/></div>
                <div x-data="{ later: false }">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600"><input type="checkbox" x-model="later" class="h-4 w-4 rounded border-slate-300 text-brand-600"> Entering this visit later (power or network failure)</label>
                    <div x-show="later" x-cloak class="mt-3"><x-field label="Actual arrival time" name="arrived_at" type="datetime-local" :max="now()->format('Y-m-d\TH:i')" x-bind:disabled="!later"/></div>
                </div>
                @if($restricted->isNotEmpty())
                    <x-field label="Restricted category" name="restricted_category" type="select" :options="$restricted->all()" optionsPlaceholder="Not restricted" hint="Counselling and reproductive-health visits are visible only to named staff."/>
                @endif
            </div>
        </x-section>

        <x-btn type="submit" icon="log-in" class="w-full !py-3">Sign in and add to queue</x-btn>
    </div>
</form>
@endsection
