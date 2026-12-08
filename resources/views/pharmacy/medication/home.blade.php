@extends('layouts.app')
@section('title', 'Home medicines')

@section('content')
<x-page-header title="Medicines brought from home" subtitle="Stored, recorded and given by the clinic on the parent's instructions.">
    <x-btn icon="plus" @click="$dispatch('open-modal', 'add-home-medicine')">Record medicine</x-btn>
</x-page-header>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    @foreach(['active' => 'In the clinic', 'returned' => 'Returned', 'finished' => 'Finished', 'disposed' => 'Disposed', 'all' => 'All'] as $k => $l)
        <a href="{{ route('home-medicines.index', ['status' => $k]) }}" class="rounded-full px-3.5 py-1.5 font-medium transition {{ $status === $k ? 'bg-brand-600 text-white shadow-brand' : 'bg-white text-slate-600 shadow-card hover:text-slate-900' }}">{{ $l }}</a>
    @endforeach
</div>

<x-card :padded="false" x-data="{ m: {} }">
    @if($medicines->isEmpty())
        <x-empty icon="package-open" title="No medicines recorded"/>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Student</th><th>Medicine</th><th>Parent's instructions</th><th class="text-right">Left</th><th>Expires</th><th>Stored</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($medicines as $h)
                <tr>
                    <td><x-patient-chip :patient="$h->patient"/></td>
                    <td class="font-semibold text-slate-800">{{ $h->name }}<span class="block text-xs font-normal text-slate-500">{{ $h->strength }}</span></td>
                    <td class="max-w-[16rem] text-slate-600">{{ $h->parent_instructions ?? '–' }}<span class="block text-xs text-slate-400">Received {{ $h->received_on->format('d M') }}{{ $h->received_from ? ' from '.$h->received_from : '' }}</span></td>
                    <td class="text-right tabular-nums"><b>{{ rtrim(rtrim(number_format($h->quantity_remaining, 2), '0'), '.') }}</b> <span class="text-xs text-slate-400">/ {{ rtrim(rtrim(number_format($h->quantity_received, 2), '0'), '.') }} {{ $h->unit }}</span></td>
                    <td>@if($h->expires_on)<x-badge :tone="$h->expires_on->isPast() ? 'red' : 'slate'">{{ $h->expires_on->format('M Y') }}</x-badge>@else–@endif</td>
                    <td class="text-slate-600">{{ $h->storage_location ?? '–' }}</td>
                    <td><x-badge :tone="$h->status === 'in_use' ? 'blue' : ($h->status === 'stored' ? 'green' : 'slate')" dot>{{ \App\Support\Lists::homeMedicineStatuses()[$h->status] }}</x-badge></td>
                    <td class="text-right"><div class="flex justify-end gap-1.5">
                        <x-btn :href="route('medication.round', ['patient' => $h->patient_id, 'drug' => $h->name.' '.$h->strength, 'source' => 'home'])" size="xs" variant="soft" icon="calendar-plus">Schedule</x-btn>
                        <x-btn size="xs" variant="secondary" @click="m = { id: {{ $h->id }}, status: '{{ $h->status }}', quantity_remaining: {{ $h->quantity_remaining }}, name: @js($h->name) }; $dispatch('open-modal', 'update-home-medicine')">Update</x-btn>
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $medicines->links() }}
    @endif

    <x-modal name="update-home-medicine" title="Update medicine" icon="pencil">
        <form method="POST" :action="'{{ url('medication/home-medicines') }}/' + m.id" class="space-y-4">@csrf @method('PUT') <input type="hidden" name="_modal" value="update-home-medicine">
            <p class="text-sm font-semibold text-slate-800" x-text="m.name"></p>
            <x-field label="Status" name="status" type="select" :options="\App\Support\Lists::homeMedicineStatuses()" x-model="m.status" required/>
            <x-field label="Quantity left" name="quantity_remaining" type="number" step="0.01" min="0" x-model="m.quantity_remaining" required/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
        </form>
    </x-modal>
</x-card>

<x-modal name="add-home-medicine" title="Record a medicine from home" icon="package-open" wide>
    <form method="POST" action="{{ route('home-medicines.store') }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="add-home-medicine">
        <x-patient-picker :autofocus="false"/>
        <div class="grid gap-4 sm:grid-cols-3"><x-field class="sm:col-span-2" label="Medicine" name="name" required/><x-field label="Strength" name="strength" placeholder="500 mg"/></div>
        <div class="grid gap-4 sm:grid-cols-3"><x-field label="Quantity received" name="quantity_received" type="number" step="0.01" min="0.01" required/><x-field label="Unit" name="unit" value="tablet" required/><x-field label="Expires" name="expires_on" type="date"/></div>
        <x-field label="Parent's instructions" name="parent_instructions" type="textarea" :rows="2" placeholder="Dose, times, what it is for"/>
        <div class="grid gap-4 sm:grid-cols-3"><x-field label="Received on" name="received_on" type="date" :value="today()->toDateString()" required/><x-field label="Received from" name="received_from" placeholder="Mother, driver…"/><x-field label="Stored in" name="storage_location" placeholder="Fridge, cabinet B"/></div>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
    </form>
</x-modal>
@endsection
