@extends('layouts.app')
@section('title', 'Edit '.$role->name)

@section('content')
<x-page-header :title="$role->name" subtitle="Tick what this role may do. Changes apply the next time each person opens a page." :back="[route('roles.index'), 'All roles']"/>

@if($locked)
    <x-alert tone="info" class="mb-6">The super admin role cannot be edited: it always has every permission, so the clinic can never lock itself out.</x-alert>
@endif

<form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-6">
    @csrf @method('PUT')
    <x-section title="Role" icon="tag"><div class="grid gap-4 sm:grid-cols-2"><x-field label="Name" name="name" :value="$role->name" required :disabled="$locked"/><x-field label="Description" name="description" :value="$role->description" :disabled="$locked"/></div></x-section>

    <div class="grid gap-6 xl:grid-cols-2">
        @foreach($groups as $group => $perms)
            <x-section :title="$group" icon="check-check" x-data="{ all: false }">
                <x-slot:actions>@unless($locked)<button type="button" class="text-xs font-semibold text-brand-600 hover:underline" @click="all = !all; $el.closest('section').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = all)">Toggle all</button>@endunless</x-slot:actions>
                <div class="space-y-1.5">
                    @foreach($perms as $key => $label)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl px-3 py-2 transition hover:bg-slate-50 has-[:checked]:bg-brand-50/60">
                            <input type="checkbox" name="permissions[]" value="{{ $key }}" @checked($locked || in_array($key, old('permissions', $granted))) @disabled($locked) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-200">
                            <span class="text-sm"><span class="font-medium text-slate-800">{{ $label }}</span><span class="block font-mono text-[0.68rem] text-slate-400">{{ $key }}</span></span>
                        </label>
                    @endforeach
                </div>
            </x-section>
        @endforeach
    </div>

    @unless($locked)<div class="sticky bottom-4 flex justify-end gap-3 rounded-2xl bg-white p-4 shadow-pop"><x-btn :href="route('roles.index')" variant="secondary">Cancel</x-btn><x-btn type="submit" icon="save">Save permissions</x-btn></div>@endunless
</form>
@endsection
