@extends('layouts.app')
@section('title', 'Privacy and retention')

@section('content')
<x-page-header title="Privacy and retention" subtitle="Restricted categories, the confidentiality notice and record retention, aligned with the Nigeria Data Protection Act 2023."/>

<section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="file-signature" :tone="$consent['pct'] >= 90 ? 'green' : 'amber'" label="Treatment consent on file" :value="$consent['pct'].'%'" :hint="$consent['with'].' of '.$consent['active'].' active students'"/>
    <x-stat icon="lock" tone="violet" label="Restricted visits" :value="$restrictedVisits" hint="Visible to named staff only"/>
    <x-stat icon="scroll-text" tone="blue" label="Audit entries" :value="number_format($auditCount)" :hint="$auditSince ? 'Since '.\Illuminate\Support\Carbon::parse($auditSince)->format('d M Y') : null"/>
    <x-stat icon="archive" :tone="$overdueCount ? 'amber' : 'green'" label="Past retention period" :value="$overdueCount" :hint="'Archived over '.$years.' years ago'"/>
</section>

<div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
    <div class="space-y-6">
        <x-section title="Restricted categories" icon="lock-keyhole" subtitle="Counselling and sexual and reproductive health visits can be opened only by the staff you name here. Even the super admin must be named." :padded="false">
            <div class="mt-3 divide-y divide-slate-100">
                @foreach($users as $u)
                    <form method="POST" action="{{ route('privacy.access', $u) }}" class="flex flex-wrap items-center gap-x-5 gap-y-2 px-5 py-3 sm:px-6">@csrf @method('PUT')
                        <div class="flex min-w-[12rem] flex-1 items-center gap-3"><x-avatar :user="$u" class="h-9 w-9"/><div class="leading-tight"><p class="text-sm font-semibold text-slate-800">{{ $u->name }}</p><p class="text-xs text-slate-500">{{ $u->role?->name }}</p></div></div>
                        @foreach($categories as $key => $label)
                            <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="categories[]" value="{{ $key }}" @checked(in_array($key, $access[$u->id] ?? [])) class="h-4 w-4 rounded border-slate-300 text-brand-600">{{ $label }}</label>
                        @endforeach
                        <x-btn type="submit" size="xs" variant="soft" icon="save">Save</x-btn>
                    </form>
                @endforeach
            </div>
        </x-section>

        <x-section title="Records past the retention period" icon="archive" :subtitle="'Archived records older than '.$years.' years are listed for review. The system never deletes them on its own.'">
            @if($overdue->isEmpty())<x-empty icon="circle-check" title="Nothing is past its retention period"/>@else
                <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="tbl tbl-compact"><thead><tr><th>Patient</th><th>Status</th><th>Archived</th></tr></thead>
                    <tbody>@foreach($overdue as $p)<tr><td>{{ $p->full_name }} <span class="text-xs text-slate-400">{{ $p->clinic_no }}</span></td><td>{{ ucfirst($p->status) }}</td><td>{{ $p->archived_at->format('d M Y') }}</td></tr>@endforeach</tbody></table></div>
                <p class="mt-2 text-xs text-slate-500">Showing up to 50 of {{ $overdueCount }}. Decide with the school and the data protection officer whether to anonymise or securely destroy them, then record the decision.</p>
            @endif
        </x-section>
    </div>

    <div class="space-y-6">
        <x-section title="Confidentiality notice and print footer" icon="file-lock">
            <form method="POST" action="{{ route('privacy.notice') }}" class="space-y-4">@csrf @method('PUT')
                <x-field label="Notice shown on the sign-in page" name="confidentiality_notice" type="textarea" :rows="6" :value="$notice" required/>
                <x-field label="Footer printed on every record" name="print_footer" type="textarea" :rows="2" :value="$footer" required/>
                <x-btn type="submit" icon="save">Save notices</x-btn>
            </form>
        </x-section>
        <x-section title="Data protection checklist" icon="clipboard-check">
            <ul class="space-y-2.5 text-sm">
                @foreach([
                    ['Consent for treatment recorded', $consent['pct'] >= 90, 'Record it on the patient\'s Guardians and consent tab'],
                    ['Every view, change, print and export is logged', true, 'Audit log is always on'],
                    ['Access limited by role', true, 'Edit under Roles and permissions'],
                    ['Automatic sign-out after inactivity', true, 'Set under School and clinic settings'],
                    ['Records archived, never erased', true, 'Soft delete for all clinical data'],
                    ['Retention period defined', $years > 0, $years.' years'],
                ] as [$label, $ok, $hint])
                    <li class="flex items-start gap-2.5"><x-icon :name="$ok ? 'circle-check' : 'circle-alert'" class="mt-0.5 h-4 w-4 {{ $ok ? 'text-emerald-500' : 'text-amber-500' }}"/><span><span class="font-medium text-slate-800">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $hint }}</span></span></li>
                @endforeach
            </ul>
        </x-section>
    </div>
</div>
@endsection
