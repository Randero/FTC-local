@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $actions = collect([
        ['label' => 'Register a patient', 'url' => route('patients.create'), 'icon' => 'user-plus', 'perm' => 'patients.create'],
        ['label' => 'All patients', 'url' => route('patients.index'), 'icon' => 'users', 'perm' => 'patients.view'],
    ])->filter(fn ($a) => $user->can($a['perm']))->values()->all();
@endphp
@include('dashboard._header', ['actions' => $actions, 'subtitle' => 'Student records and registration.'])

<section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat icon="users" tone="blue" label="Active patients" :value="number_format($patientCount)"/>
</section>
@endsection
