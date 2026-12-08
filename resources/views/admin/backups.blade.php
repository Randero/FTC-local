@extends('layouts.app')
@section('title', 'Backups')

@section('content')
@php($fresh = $last && $last->created_at->gt(now()->subHours(36)))
<x-page-header title="Backups" subtitle="Daily automatic backup of the whole database to a second drive, with one-click manual backup and guided restore.">
    <form method="POST" action="{{ route('backups.store') }}">@csrf<x-btn type="submit" icon="hard-drive-download">Back up now</x-btn></form>
</x-page-header>

<section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="database-backup" :tone="$fresh ? 'green' : 'red'" label="Last backup" :value="$last ? $last->created_at->diffForHumans() : 'Never'" :hint="$last ? $last->created_at->format('d M Y, H:i').' · '.$last->sizeLabel() : 'Make one now'" :pulse="! $fresh"/>
    <x-stat icon="clock" tone="blue" label="Daily backup runs at" :value="$time" hint="Needs the Windows scheduled task"/>
    <x-stat icon="layers" tone="violet" label="Kept" :value="$keepDaily.' daily'" :hint="'plus '.$keepMonthly.' monthly'"/>
    <x-stat icon="hard-drive" :tone="$external ? 'teal' : 'amber'" label="Backup folder" :value="$external ? 'Second drive' : 'Same drive'" :hint="$free ? round($free / 1073741824, 1).' GB free' : null"/>
</section>

@unless($external)
    <x-alert tone="warning" title="Backups are on the same drive as the system" class="mb-6">If this computer's disk fails, the backups go with it. Set <code class="rounded bg-white/60 px-1 font-mono text-xs">CLINIC_BACKUP_DISK_PATH</code> in the <code class="rounded bg-white/60 px-1 font-mono text-xs">.env</code> file to a folder on a second drive or an external disk (for example <code class="rounded bg-white/60 px-1 font-mono text-xs">D:\ClinicBackups</code>).</x-alert>
@endunless
<p class="mb-4 text-xs text-slate-500">Saving to: <code class="font-mono">{{ $dir }}</code></p>

<x-card :padded="false" x-data="{ b: {} }">
    <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Backup history</h3></div>
    @if($backups->isEmpty())<x-empty icon="database-backup" title="No backups yet"/>@else
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>When</th><th>File</th><th>Type</th><th class="text-right">Size</th><th>By</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach($backups as $b)
            <tr><td class="whitespace-nowrap">{{ $b->created_at->format('d M Y, H:i') }}</td><td class="font-mono text-xs">{{ $b->filename }}</td>
                <td><x-badge :tone="['auto' => 'blue', 'manual' => 'green', 'pre_restore' => 'amber'][$b->type] ?? 'slate'">{{ ['auto' => 'Daily', 'manual' => 'Manual', 'pre_restore' => 'Before a restore'][$b->type] ?? $b->type }}</x-badge></td>
                <td class="text-right tabular-nums">{{ $b->sizeLabel() }}</td><td class="text-slate-600">{{ $b->creator?->name ?? 'Scheduler' }}</td>
                <td>@if($b->status === 'failed')<x-badge tone="red" dot title="{{ $b->note }}">Failed</x-badge>@elseif(! is_file($b->path))<x-badge tone="amber" dot>File missing</x-badge>@else<x-badge tone="green" dot>Saved</x-badge>@endif</td>
                <td class="text-right"><div class="flex justify-end gap-1.5">
                    @if($b->status === 'success' && is_file($b->path))
                        <x-btn :href="route('backups.download', $b)" size="xs" variant="secondary" icon="download">Download</x-btn>
                        <x-btn size="xs" variant="ghost" class="text-red-600" icon="history" @click="b = { id: {{ $b->id }}, name: @js($b->filename), when: @js($b->created_at->format('d M Y, H:i')) }; $dispatch('open-modal', 'restore')">Restore</x-btn>
                    @endif
                    <form method="POST" action="{{ route('backups.destroy', $b) }}" data-confirm="Delete this backup file?" data-confirm-label="Delete">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Delete"><x-icon name="trash-2" class="h-4 w-4"/></button></form>
                </div></td></tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $backups->links() }}@endif

    <x-modal name="restore" title="Restore the database" icon="triangle-alert">
        <form method="POST" :action="'{{ url('admin/backups') }}/' + b.id + '/restore'" class="space-y-4">@csrf <input type="hidden" name="_modal" value="restore">
            <x-alert tone="danger" title="This replaces everything">The whole database goes back to how it was on <b x-text="b.when"></b>. Anything entered since then is lost. A safety copy of the current data is made first, and everyone is signed out.</x-alert>
            <p class="font-mono text-xs text-slate-500" x-text="b.name"></p>
            <x-field label="Type RESTORE to confirm" name="confirm" required autocomplete="off"/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" variant="danger" icon="history">Restore this backup</x-btn></div>
        </form>
    </x-modal>
</x-card>
@endsection
