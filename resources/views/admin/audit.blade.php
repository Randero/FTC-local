@extends('layouts.app')
@section('title', 'Audit log')

@section('content')
<x-page-header title="Audit log" subtitle="Every view, creation, change, deletion, print, export and sign-in: who, what, when and from which computer. These entries cannot be edited or deleted."/>

<section class="mb-5 grid gap-4 sm:grid-cols-3">
    <x-stat icon="scroll-text" tone="blue" label="Entries today" :value="number_format($today)"/>
    <x-stat icon="shield-alert" tone="red" label="Failed sign-ins, 7 days" :value="$failed"/>
    <x-stat icon="eye" tone="violet" label="Most records opened, 7 days" :value="$top->first()?->user_name ?? '–'" :hint="$top->first() ? $top->first()->c.' views' : null"/>
</section>

<x-card :padded="false" x-data="{ open: null }">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7">
        <x-field label="Staff" name="user" type="select" :options="$users" :value="request('user')" optionsPlaceholder="Everyone"/>
        <x-field label="Action" name="event" type="select" :options="collect($events)->combine($events)->all()" :value="request('event')" optionsPlaceholder="Any"/>
        <x-field label="From" name="from" type="date" :value="request('from')"/><x-field label="To" name="to" type="date" :value="request('to')"/>
        <x-field label="Patient" name="patient" :value="request('patient')" placeholder="Whose record"/>
        <x-field label="Text / IP" name="q" :value="request('q')"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('audit.index')" variant="secondary">Clear</x-btn></div>
    </form>
    @if($logs->isEmpty())<x-empty icon="scroll-text" title="No entries match"/>@else
    <div class="overflow-x-auto"><table class="tbl tbl-compact">
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>What</th><th>Patient</th><th>Computer</th><th></th></tr></thead>
        <tbody>
        @foreach($logs as $l)
            @php($tone = ['create' => 'green', 'update' => 'blue', 'delete' => 'red', 'view' => 'slate', 'print' => 'violet', 'export' => 'amber', 'login' => 'green', 'logout' => 'slate', 'login_failed' => 'red', 'backup' => 'teal', 'restore' => 'red'][$l->event] ?? 'slate')
            <tr>
                <td class="whitespace-nowrap tabular-nums text-slate-600">{{ $l->created_at->format('d M Y, H:i:s') }}</td>
                <td class="font-medium text-slate-800">{{ $l->user_name ?? 'System' }}</td>
                <td><x-badge :tone="$tone">{{ str_replace('_', ' ', $l->event) }}</x-badge></td>
                <td class="max-w-[22rem] truncate text-slate-600" title="{{ $l->description }}">{{ $l->description }}</td>
                <td class="text-slate-600">{{ $l->patient?->full_name ?? '–' }}</td>
                <td class="whitespace-nowrap text-xs text-slate-500">{{ $l->computer }}<span class="block font-mono">{{ $l->ip_address }}</span></td>
                <td class="text-right">@if($l->old_values || $l->new_values)<button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="open = open === {{ $l->id }} ? null : {{ $l->id }}">Changes</button>@endif</td>
            </tr>
            @if($l->old_values || $l->new_values)
                <tr x-show="open === {{ $l->id }}" x-cloak><td colspan="7" class="!bg-slate-50/80"><div class="grid gap-4 text-xs md:grid-cols-2">
                    @if($l->old_values)<div><p class="mb-1 font-bold uppercase tracking-wide text-red-600">Before</p><pre class="whitespace-pre-wrap break-words rounded-lg bg-white p-3 font-mono text-slate-700">{{ json_encode($l->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>@endif
                    @if($l->new_values)<div><p class="mb-1 font-bold uppercase tracking-wide text-emerald-600">After</p><pre class="whitespace-pre-wrap break-words rounded-lg bg-white p-3 font-mono text-slate-700">{{ json_encode($l->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></div>@endif
                </div></td></tr>
            @endif
        @endforeach
        </tbody>
    </table></div>
    {{ $logs->links() }}@endif
</x-card>
@endsection
