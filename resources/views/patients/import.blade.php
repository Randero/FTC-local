@extends('layouts.app')
@section('title', 'Import patients')

@section('content')
<x-page-header title="Import students" subtitle="Upload a class list from Excel (.xlsx) or CSV. You will see a checked preview before anything is saved." :back="[route('patients.index'), 'All patients']">
    <x-btn :href="route('patients.import.template')" variant="secondary" icon="download">Download template</x-btn>
</x-page-header>

@if(! $preview)
<div class="grid gap-6 lg:grid-cols-[1fr_1.2fr]">
    <x-section title="1. Choose a file" icon="file-up">
        <form method="POST" action="{{ route('patients.import.preview') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <x-field label="Excel or CSV file" name="file" type="file" accept=".xlsx,.csv" required hint="Up to 10 MB. The first sheet is read; the first row must be the column names."/>
            <x-btn type="submit" icon="scan-search">Check the file</x-btn>
        </form>
    </x-section>
    <x-section title="Columns" icon="table-properties" subtitle="Names are matched ignoring capital letters and spaces">
        <div class="flex flex-wrap gap-1.5">@foreach($columns as $c)<code class="rounded-lg bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">{{ $c }}</code>@endforeach</div>
        <ul class="mt-4 space-y-1.5 text-sm text-slate-500">
            <li>• <b class="text-slate-700">first_name</b>, <b class="text-slate-700">last_name</b> and <b class="text-slate-700">gender</b> are required.</li>
            <li>• <b class="text-slate-700">class, arm, house, hostel</b> must already exist (Administration › Master lists).</li>
            <li>• Dates: 2012-03-14 or 14/03/2012. <b class="text-slate-700">residence</b>: boarding or day.</li>
            <li>• Rows whose admission number already exists are skipped, or updated if you choose.</li>
        </ul>
    </x-section>
</div>
@else
    @php($p = $preview)
    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-stat icon="circle-check" tone="green" label="Rows ready" :value="$p['ok']"/>
        <x-stat icon="circle-alert" tone="rose" label="Rows with problems" :value="$p['bad']" hint="Will be skipped"/>
        <x-stat icon="copy" tone="amber" label="Already registered" :value="$p['duplicates']" hint="Same admission number"/>
    </div>

    <x-card :padded="false" class="mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div><p class="text-sm font-semibold text-slate-800">{{ $p['filename'] }}</p><p class="text-xs text-slate-500">{{ count($p['rows']) }} rows read</p></div>
            <form method="POST" action="{{ route('patients.import.store') }}" class="flex flex-wrap items-center gap-4">
                @csrf <input type="hidden" name="token" value="{{ $p['token'] }}"><input type="hidden" name="ext" value="{{ $p['ext'] }}">
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="update_existing" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600"> Update students that already exist</label>
                <x-btn :href="route('patients.import')" variant="secondary">Cancel</x-btn>
                <x-btn type="submit" icon="check" :disabled="$p['ok'] === 0">Import {{ $p['ok'] }} students</x-btn>
            </form>
        </div>
        <div class="max-h-[32rem] overflow-auto">
            <table class="tbl tbl-compact">
                <thead class="sticky top-0"><tr><th>Row</th><th>Name</th><th>Class</th><th>Admission no.</th><th>Result</th></tr></thead>
                <tbody>
                @foreach(array_slice($p['rows'], 0, 300) as $r)
                    <tr>
                        <td class="tabular-nums text-slate-400">{{ $r['line'] }}</td>
                        <td class="font-medium text-slate-800">{{ $r['name'] ?: '–' }}</td>
                        <td>{{ $r['class'] ?? '–' }}</td>
                        <td class="font-mono text-xs">{{ $r['attrs']['admission_no'] ?? '–' }}</td>
                        <td>
                            @if($r['errors'])<x-badge tone="red">{{ implode('; ', $r['errors']) }}</x-badge>
                            @elseif($r['duplicate'])<x-badge tone="amber">Already registered</x-badge>
                            @else<x-badge tone="green" dot>Ready</x-badge>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if(count($p['rows']) > 300)<p class="px-5 py-3 text-xs text-slate-500">Showing the first 300 of {{ count($p['rows']) }} rows. All rows are imported.</p>@endif
        </div>
    </x-card>
@endif
@endsection
