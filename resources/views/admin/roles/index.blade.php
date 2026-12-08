@extends('layouts.app')
@section('title', 'Roles and permissions')

@section('content')
<x-page-header title="Roles and permissions" subtitle="Decide what each role can see and do. The super admin role always has everything."/>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
    @foreach($roles as $r)
        <a href="{{ route('roles.edit', $r) }}" class="group block rounded-[var(--radius-card)] bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-pop">
            <div class="flex items-start justify-between"><span class="flex h-11 w-11 items-center justify-center rounded-xl {{ $r->isSuperAdmin() ? 'bg-violet-50 text-violet-600' : 'bg-brand-50 text-brand-600' }}"><x-icon :name="$r->isSuperAdmin() ? 'shield' : 'user-cog'" class="h-5 w-5"/></span>@if($r->isSuperAdmin())<x-badge tone="violet">Locked</x-badge>@endif</div>
            <p class="mt-3 font-semibold text-slate-900 group-hover:text-brand-600">{{ $r->name }}</p>
            <p class="mt-1 min-h-[2.5rem] text-sm text-slate-500">{{ $r->description }}</p>
            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500"><span><b class="text-slate-800">{{ $r->users_count }}</b> {{ $r->users_count == 1 ? 'person' : 'people' }}</span><span><b class="text-slate-800">{{ $r->isSuperAdmin() ? $total : $r->permissions_count }}</b> of {{ $total }} permissions</span></div>
        </a>
    @endforeach
</div>
@endsection
