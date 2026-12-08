@extends('layouts.app')
@section('title', 'Class promotion')

@section('content')
<x-page-header title="Annual class promotion" subtitle="Move every student up one class at the start of the new session. Final-year students graduate and are archived, not deleted." :back="[route('patients.index'), 'All patients']"/>

<x-alert tone="warning" title="Back up first" class="mb-6">Make a backup before you run the promotion. It changes the class of many students at once.<a href="{{ route('backups.index') }}" class="ml-1 font-semibold underline">Open backups</a></x-alert>

<form method="POST" action="{{ route('patients.promotion.run') }}" class="grid gap-6 lg:grid-cols-[1.4fr_1fr]" x-data="{ picked: {{ $classes->pluck('id')->toJson() }} }">
    @csrf
    <x-card :padded="false">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Choose classes to promote</h3></div>
        <table class="tbl">
            <thead><tr><th class="w-10"></th><th>Class</th><th>Active students</th><th>Moves to</th></tr></thead>
            <tbody>
            @foreach($classes as $c)
                <tr>
                    <td><input type="checkbox" name="classes[]" value="{{ $c->id }}" x-model="picked" class="h-4 w-4 rounded border-slate-300 text-brand-600"></td>
                    <td class="font-semibold text-slate-800">{{ $c->name }}</td>
                    <td class="tabular-nums">{{ $c->active_count }}</td>
                    <td>@if($c->is_final || ! $c->nextClass)<x-badge tone="amber">Graduates (archived)</x-badge>@else<span class="inline-flex items-center gap-1.5"><x-icon name="arrow-right" class="h-4 w-4 text-slate-400"/> <b>{{ $c->nextClass->name }}</b></span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-card>

    <x-section title="Before you run it" icon="shield-check">
        <div class="space-y-4">
            <x-field label="Students to hold back (repeaters)" name="hold_back" type="textarea" :rows="4" placeholder="Admission numbers separated by commas or new lines"/>
            <x-field label="I have made a backup and want to promote the selected classes" name="confirm" type="checkbox"/>
            <x-btn type="submit" icon="graduation-cap" class="w-full">Run promotion</x-btn>
        </div>
    </x-section>
</form>
@endsection
