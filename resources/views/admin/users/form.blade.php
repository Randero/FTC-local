@extends('layouts.app')
@php($editing = $user->exists)
@section('title', $editing ? 'Edit '.$user->name : 'Add staff')

@section('content')
<x-page-header :title="$editing ? 'Edit staff account' : 'Add a staff account'" :subtitle="$editing ? $user->email : 'A temporary password is generated and shown once after you save.'" :back="[route('users.index'), 'Staff accounts']"/>

<form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="mx-auto max-w-4xl space-y-6" x-data="{ role: '{{ old('role_id', $user->role_id) }}', roles: @js($roles->mapWithKeys(fn ($r) => [$r->id => ['slug' => $r->slug, 'desc' => $r->description]])) }">
    @csrf @if($editing) @method('PUT') @endif
    <x-section title="Person" icon="user-round">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Full name" name="name" :value="$user->name" required/>
            <x-field label="Email (used to sign in)" name="email" type="email" :value="$user->email" required/>
            <x-field label="Phone" name="phone" type="tel" :value="$user->phone"/>
            <x-field label="Job title" name="job_title" :value="$user->job_title" placeholder="School nurse, Matron…"/>
        </div>
    </x-section>
    <x-section title="Role and access" icon="shield-check" subtitle="What this person can see and do is set by the role. Edit roles under Roles and permissions.">
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach($roles as $r)
                <label class="cursor-pointer"><input type="radio" name="role_id" value="{{ $r->id }}" x-model="role" class="peer sr-only" required>
                    <span class="block h-full rounded-xl border border-slate-200 p-3.5 transition hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:ring-4 peer-checked:ring-brand-100"><b class="text-sm text-slate-800">{{ $r->name }}</b><span class="mt-0.5 block text-xs text-slate-500">{{ $r->description }}</span></span></label>
            @endforeach
        </div>
        @error('role_id')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        <div class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2" x-show="['class_teacher', 'house_master'].includes(roles[role]?.slug)" x-cloak>
            <x-field label="Class (for a class teacher)" name="assigned_class_id" quick-add="classes" type="select" :options="$classes" :value="$user->assigned_class_id" optionsPlaceholder="None" hint="They receive clinic notices for this class only."/>
            <x-field label="House (for a house master / matron)" name="assigned_house_id" quick-add="houses" type="select" :options="$houses" :value="$user->assigned_house_id" optionsPlaceholder="None" hint="They see sick bay and notices for this house only."/>
        </div>
    </x-section>
    <div class="flex justify-end gap-3"><x-btn :href="route('users.index')" variant="secondary">Cancel</x-btn><x-btn type="submit" icon="save">{{ $editing ? 'Save changes' : 'Create account' }}</x-btn></div>
</form>
@endsection
