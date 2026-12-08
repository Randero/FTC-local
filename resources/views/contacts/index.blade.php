@extends('layouts.app')
@section('title', 'Parent contact log')

@section('content')
<x-page-header title="Parent contact log" subtitle="Every call, message and meeting with a parent or guardian, so the clinic can show who was told, when and by whom.">
    <x-btn icon="plus" @click="$dispatch('open-modal', 'new-contact')">Log a contact</x-btn>
</x-page-header>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4">
        <x-field label="Student" name="q" :value="request('q')" placeholder="Name or number"/>
        <x-field label="How" name="method" type="select" :options="\App\Support\Lists::contactMethods()" :value="request('method')" optionsPlaceholder="Any"/>
        <div class="flex items-end gap-2 sm:col-span-2"><x-btn type="submit" icon="filter">Filter</x-btn><x-btn :href="route('contacts.index')" variant="secondary">Clear</x-btn></div>
    </form>
    @if($contacts->isEmpty())
        <x-empty icon="phone" title="No contacts logged"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>When</th><th>Student</th><th>Guardian</th><th>How</th><th>Purpose / message</th><th>Outcome</th><th>By</th></tr></thead>
            <tbody>
            @foreach($contacts as $c)
                <tr>
                    <td class="whitespace-nowrap">{{ $c->contacted_at->format('d M, H:i') }}</td>
                    <td><x-patient-chip :patient="$c->patient"/></td>
                    <td>{{ $c->guardian?->name ?? '–' }}<span class="block text-xs text-slate-500">{{ $c->guardian?->phone }}</span></td>
                    <td><x-badge tone="blue">{{ \App\Support\Lists::contactMethods()[$c->method] }}</x-badge></td>
                    <td class="max-w-[18rem]"><p class="font-medium text-slate-800">{{ $c->purpose ?? '–' }}</p><p class="truncate text-xs text-slate-500">{{ $c->message }}</p></td>
                    <td class="max-w-[12rem] truncate text-slate-600">{{ $c->outcome ?? '–' }}</td>
                    <td class="text-slate-600">{{ $c->contactedBy?->name }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $contacts->links() }}
    @endif
</x-card>

<x-modal name="new-contact" title="Log a contact" icon="phone-call" wide>
    <form method="POST" action="{{ route('contacts.store') }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="new-contact">
        <x-patient-picker :autofocus="false" :all="true"/>
        <div class="grid gap-4 sm:grid-cols-2"><x-field label="How" name="method" type="select" :options="\App\Support\Lists::contactMethods()" required/><x-field label="Purpose" name="purpose" placeholder="Review, medication, absence…"/></div>
        <x-field label="Message / what was said" name="message" type="textarea" :rows="3"/>
        <x-field label="Outcome" name="outcome"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
    </form>
</x-modal>
@endsection
