@extends('layouts.app')
@section('title', 'Staff accounts')

@section('content')
<x-page-header title="Staff accounts" subtitle="Create, edit, suspend and reset accounts. New and reset accounts get a temporary password that must be changed at first sign-in.">
    <x-btn :href="route('users.create')" icon="user-plus">Add staff</x-btn>
</x-page-header>

@if(session('temp_password'))
    @php($t = session('temp_password'))
    <div class="mb-6 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5" x-data="{ copied: false }">
        <p class="flex items-center gap-2 text-sm font-bold text-amber-900"><x-icon name="key-round" class="h-5 w-5"/> Temporary password for {{ $t['name'] }}: shown once, write it down now</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <code class="rounded-xl bg-white px-4 py-2.5 font-mono text-lg font-bold tracking-wider text-slate-900 shadow-card" id="tp">{{ $t['password'] }}</code>
            <x-btn variant="secondary" icon="copy" @click="navigator.clipboard.writeText('{{ $t['password'] }}'); copied = true; setTimeout(() => copied = false, 2000)"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
            <span class="text-sm text-amber-800">Sign-in: <b>{{ $t['email'] }}</b>. They are asked to choose their own password straight away.</span>
        </div>
    </div>
@endif

<x-card :padded="false">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4">
        <x-field label="Search" name="q" :value="request('q')" placeholder="Name or email"/>
        <x-field label="Role" name="role" type="select" :options="$roles->all()" :value="request('role')" optionsPlaceholder="All roles"/>
        <x-field label="Status" name="status" type="select" :options="['active' => 'Active', 'suspended' => 'Suspended', 'locked' => 'Locked out']" :value="request('status')" optionsPlaceholder="Any"/>
        <div class="flex items-end gap-2"><x-btn type="submit" icon="filter" class="flex-1">Filter</x-btn><x-btn :href="route('users.index')" variant="secondary">Clear</x-btn></div>
    </form>
    <div class="overflow-x-auto"><table class="tbl">
        <thead><tr><th>Staff</th><th>Role</th><th>Assigned to</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach($users as $u)
            <tr>
                <td><div class="flex items-center gap-3"><x-avatar :user="$u"/><div class="leading-tight"><p class="text-sm font-semibold text-slate-800">{{ $u->name }}@if($u->id === auth()->id()) <span class="text-xs font-normal text-slate-400">(you)</span>@endif</p><p class="text-xs text-slate-500">{{ $u->email }}</p></div></div></td>
                <td><x-badge :tone="$u->isSuperAdmin() ? 'violet' : 'blue'">{{ $u->role?->name ?? 'No role' }}</x-badge></td>
                <td class="text-slate-600">{{ $u->assignedClass?->name ?? $u->assignedHouse?->name ?? '–' }}</td>
                <td class="text-sm text-slate-600">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}@if($u->last_login_ip)<span class="block text-xs text-slate-400">{{ $u->last_login_ip }}</span>@endif</td>
                <td>@if($u->isLocked())<x-badge tone="red" dot>Locked until {{ $u->locked_until->format('H:i') }}</x-badge>@elseif($u->status === 'suspended')<x-badge tone="amber" dot>Suspended</x-badge>@else<x-badge tone="green" dot>Active</x-badge>@endif @if($u->must_change_password)<x-badge>Temp password</x-badge>@endif</td>
                <td class="text-right"><div class="flex justify-end gap-1.5">
                    <x-btn :href="route('users.edit', $u)" size="xs" variant="soft" icon="pencil">Edit</x-btn>
                    @if($u->isLocked())<form method="POST" action="{{ route('users.unlock', $u) }}">@csrf<x-btn type="submit" size="xs" variant="secondary" icon="lock-open">Unlock</x-btn></form>@endif
                    <form method="POST" action="{{ route('users.reset-password', $u) }}" data-confirm="Reset the password for {{ $u->name }}? They will be signed out and given a new temporary password." data-confirm-label="Reset password" data-confirm-tone="primary">@csrf<x-btn type="submit" size="xs" variant="secondary" icon="key-round">Reset</x-btn></form>
                    @if($u->id !== auth()->id())
                        @if($u->status === 'active')<form method="POST" action="{{ route('users.suspend', $u) }}" data-confirm="Suspend {{ $u->name }}? They are signed out at once and cannot sign in." data-confirm-label="Suspend">@csrf<x-btn type="submit" size="xs" variant="ghost" class="text-red-600" icon="user-x">Suspend</x-btn></form>
                        @else<form method="POST" action="{{ route('users.activate', $u) }}">@csrf<x-btn type="submit" size="xs" variant="success" icon="user-check">Reactivate</x-btn></form>@endif
                    @endif
                </div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $users->links() }}
</x-card>
@endsection
