@extends('layouts.app')
@section('title', 'My account')

@section('content')
<x-page-header title="My account" subtitle="Your details and password."/>

@if($user->must_change_password)
    <x-alert tone="warning" title="Choose a new password" class="mb-5">Your account uses a temporary password. Set your own before continuing.</x-alert>
@endif

<div class="grid gap-6 lg:grid-cols-2">
    <x-section title="Your details" icon="user-round">
        <form method="POST" action="{{ route('account.profile') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-field label="Full name" name="name" :value="$user->name" required/>
            <x-field label="Phone" name="phone" :value="$user->phone" type="tel"/>
            <div class="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-4 text-sm">
                <div><p class="text-xs text-slate-500">Email</p><p class="font-medium text-slate-800">{{ $user->email }}</p></div>
                <div><p class="text-xs text-slate-500">Role</p><p class="font-medium text-slate-800">{{ $user->role?->name }}</p></div>
                <div><p class="text-xs text-slate-500">Last sign-in</p><p class="font-medium text-slate-800">{{ $user->last_login_at?->format('d M Y, H:i') ?? '–' }}</p></div>
                <div><p class="text-xs text-slate-500">From</p><p class="font-medium text-slate-800">{{ $user->last_login_ip ?? '–' }}</p></div>
            </div>
            <x-btn type="submit" icon="save">Save details</x-btn>
        </form>
    </x-section>

    <x-section title="Change password" icon="key-round" subtitle="At least {{ $minLength }} characters with upper and lower case, a number and a symbol.">
        <form method="POST" action="{{ route('account.password') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-field label="Current password" name="current_password" type="password" required autocomplete="current-password"/>
            <x-field label="New password" name="password" type="password" required autocomplete="new-password"/>
            <x-field label="Confirm new password" name="password_confirmation" type="password" required autocomplete="new-password"/>
            <x-btn type="submit" icon="shield-check">Change password</x-btn>
        </form>
    </x-section>
</div>
@endsection
