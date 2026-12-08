@extends('layouts.app')
@section('title', 'Hospital referrals')

@section('content')
<x-page-header title="Hospital referrals" subtitle="Referred students, where they went and what happened. {{ $open }} still awaiting a hospital result.">
    <x-btn :href="route('hospitals.index')" variant="secondary" icon="hospital">Hospital directory</x-btn>
    @can('referrals.manage')<x-btn :href="route('referrals.create')" icon="plus">New referral</x-btn>@endcan
</x-page-header>

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-5">
        <x-field label="Student" name="q" :value="request('q')"/>
        <x-field label="Hospital" name="hospital" type="select" :options="$hospitals" :value="request('hospital')" optionsPlaceholder="All"/>
        <x-field label="Status" name="status" type="select" :options="\App\Support\Lists::referralStatuses()" :value="request('status')" optionsPlaceholder="Any"/>
        <x-field label="Urgency" name="urgency" type="select" :options="['routine' => 'Routine', 'urgent' => 'Urgent', 'emergency' => 'Emergency']" :value="request('urgency')" optionsPlaceholder="Any"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('referrals.index')" variant="secondary">Clear</x-btn></div>
    </form>
    @if($referrals->isEmpty())<x-empty icon="ambulance" title="No referrals found"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Referral</th><th>Student</th><th>Hospital</th><th>Reason</th><th>Urgency</th><th>Status</th><th>Parent told</th><th></th></tr></thead>
        <tbody>
        @foreach($referrals as $r)
            <tr><td><span class="font-mono text-xs font-semibold">{{ $r->referral_no }}</span><span class="block text-xs text-slate-500">{{ $r->referred_at->format('d M Y, H:i') }}</span></td>
                <td><x-patient-chip :patient="$r->patient"/></td><td>{{ $r->hospital->name }}</td><td class="max-w-[16rem] truncate text-slate-600">{{ $r->reason }}</td>
                <td><x-badge :tone="\App\Support\Lists::tone($r->urgency)" dot>{{ ucfirst($r->urgency) }}</x-badge></td>
                <td><x-badge :tone="$r->status === 'closed' || $r->status === 'returned' ? 'green' : ($r->status === 'admitted' ? 'violet' : 'amber')">{{ \App\Support\Lists::referralStatuses()[$r->status] }}</x-badge></td>
                <td>@if($r->parent_notified)<x-icon name="circle-check" class="h-5 w-5 text-emerald-500"/>@else<x-icon name="circle-x" class="h-5 w-5 text-red-400"/>@endif</td>
                <td class="text-right"><x-btn :href="route('referrals.show', $r)" size="xs" variant="soft">Open</x-btn></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $referrals->links() }}@endif
</x-card>
@endsection
