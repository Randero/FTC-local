@extends('layouts.app')
@php($editing = $patient->exists)
@section('title', $editing ? 'Edit '.$patient->full_name : 'Register a patient')

@section('content')
<x-page-header :title="$editing ? 'Edit patient' : 'Register a patient'"
    :subtitle="$editing ? $patient->full_name.' · '.$patient->clinic_no : 'A unique clinic number is generated when you save.'"
    :back="$editing ? [route('patients.show', $patient), 'Back to record'] : [route('patients.index'), 'All patients']"/>

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('patients.update', $patient) : route('patients.store') }}"
      x-data="{ type: '{{ old('type', $patient->type ?? 'student') }}', residence: '{{ old('residence', $patient->residence ?? 'day') }}' }" class="space-y-6">
    @csrf @if($editing) @method('PUT') @endif

    <x-section title="Identity" icon="id-card">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="sm:col-span-2 lg:col-span-3">
                <span class="mb-1.5 block text-sm font-medium text-slate-700">Patient type</span>
                <div class="inline-flex rounded-xl bg-slate-100 p-1">
                    @foreach(\App\Support\Lists::patientTypes() as $k => $label)
                        <label class="cursor-pointer"><input type="radio" name="type" value="{{ $k }}" x-model="type" class="peer sr-only"><span class="block rounded-lg px-5 py-1.5 text-sm font-semibold text-slate-500 peer-checked:bg-white peer-checked:text-brand-700 peer-checked:shadow-card">{{ $label }}</span></label>
                    @endforeach
                </div>
            </div>
            <x-field label="First name" name="first_name" :value="$patient->first_name" required/>
            <x-field label="Last name (surname)" name="last_name" :value="$patient->last_name" required/>
            <x-field label="Other names" name="other_names" :value="$patient->other_names"/>
            <x-field label="Gender" name="gender" type="select" :options="\App\Support\Lists::genders()" :value="$patient->gender" optionsPlaceholder="Choose…" required/>
            <x-field label="Date of birth" name="date_of_birth" type="date" :value="$patient->date_of_birth?->format('Y-m-d')" :max="now()->subDay()->format('Y-m-d')"/>
            <div x-show="type === 'student'"><x-field label="Admission number" name="admission_no" :value="$patient->admission_no" hint="Must be unique"/></div>
            <div x-show="type === 'staff'" x-cloak><x-field label="Staff number" name="staff_no" :value="$patient->staff_no"/></div>
            <x-field label="Photo" name="photo" type="file" accept="image/*" hint="Optional. Helps identify students at the clinic."/>
        </div>
    </x-section>

    <div x-show="type === 'student'" class="space-y-6">
        <x-section title="School placement" icon="school">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-field label="Class" name="school_class_id" quick-add="classes" type="select" :options="$classes" :value="$patient->school_class_id" optionsPlaceholder="Choose…"/>
                <x-field label="Arm" name="arm_id" quick-add="arms" type="select" :options="$arms" :value="$patient->arm_id" optionsPlaceholder="Choose…"/>
                <x-field label="House" name="house_id" quick-add="houses" type="select" :options="$houses" :value="$patient->house_id" optionsPlaceholder="Choose…"/>
                <x-field label="Boarding or day" name="residence" type="select" :options="\App\Support\Lists::residence()" :value="$patient->residence" x-model="residence" required/>
                <div x-show="residence === 'boarding'"><x-field label="Hostel" name="hostel_id" quick-add="hostels" type="select" :options="$hostels" :value="$patient->hostel_id" optionsPlaceholder="Choose…"/></div>
                <x-field label="Session of admission" name="admission_session_id" type="select" :options="$sessions" :value="$patient->admission_session_id" optionsPlaceholder="Choose…"/>
            </div>
        </x-section>
    </div>
    <input type="hidden" name="residence" value="day" x-bind:disabled="type === 'student'">

    <x-section title="Contact" icon="phone">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Phone" name="phone" type="tel" :value="$patient->phone" hint="For staff members"/>
            <x-field label="Home address" name="address" type="textarea" :rows="2" :value="$patient->address"/>
        </div>
    </x-section>

    @can('patients.medical_edit')
    <x-section title="Medical basics" icon="heart-pulse" subtitle="Allergies, conditions and long-term medicines are added on the patient's record after saving.">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field label="Blood group" name="blood_group" type="select" :options="$bloodGroups" :value="$patient->blood_group" optionsPlaceholder="Unknown"/>
            <x-field label="Genotype" name="genotype" type="select" :options="$genotypes" :value="$patient->genotype" optionsPlaceholder="Unknown"/>
            <x-field label="Height (cm)" name="height_cm" type="number" step="0.1" :value="$patient->height_cm"/>
            <x-field label="Weight (kg)" name="weight_kg" type="number" step="0.1" :value="$patient->weight_kg"/>
            <x-field class="sm:col-span-2" label="Disabilities" name="disabilities" type="textarea" :rows="2" :value="$patient->disabilities"/>
            <x-field class="sm:col-span-2" label="Special needs" name="special_needs" type="textarea" :rows="2" :value="$patient->special_needs"/>
        </div>
    </x-section>
    @endcan

    @unless($editing)
    <x-section title="First guardian" icon="users-round" subtitle="Add more guardians and emergency contacts later from the record.">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field label="Guardian name" name="guardian_name"/>
            <x-field label="Relationship" name="guardian_relationship" placeholder="Mother, Father, Uncle…"/>
            <x-field label="Phone" name="guardian_phone" type="tel"/>
            <x-field label="Email" name="guardian_email" type="email"/>
        </div>
    </x-section>
    @endunless

    <div class="flex flex-wrap items-center justify-end gap-3">
        <x-btn :href="$editing ? route('patients.show', $patient) : route('patients.index')" variant="secondary">Cancel</x-btn>
        <x-btn type="submit" icon="save">{{ $editing ? 'Save changes' : 'Register patient' }}</x-btn>
    </div>
</form>
@endsection
