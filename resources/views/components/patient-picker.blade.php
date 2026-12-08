@props(['name' => 'patient_id', 'label' => 'Patient', 'prefill' => null, 'required' => true, 'all' => false, 'hint' => null, 'autofocus' => true])
@php
    $oldId = old($name);
    $selected = $prefill;
    if ($oldId) {
        $p = \App\Models\Patient::query()->with('schoolClass', 'arm')->find($oldId);
        $selected = $p ? $p->pickerPayload() : $prefill;
    }
    $error = $errors->first($name);
@endphp
<div x-data="patientPicker({ url: '{{ route('patients.lookup') }}', name: '{{ $name }}', selected: @js($selected), activeOnly: {{ $all ? 'false' : 'true' }} })"
     @click.outside="open = false" {{ $attributes->merge(['class' => 'relative']) }}>
    @if($label)<label class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}@if($required)<span class="ml-0.5 text-red-500">*</span>@endif</label>@endif
    <input type="hidden" name="{{ $name }}" :value="picked ? picked.id : ''">

    <div x-show="!picked">
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-[1.1rem] w-[1.1rem] -translate-y-1/2 text-slate-400"/>
            <input x-ref="input" x-model="q" @input="search()" @focus="open = results.length > 0" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="enter()" @keydown.escape="open = false"
                   type="text" autocomplete="off" @if($autofocus) autofocus @endif placeholder="Type a name, admission number or clinic number…"
                   class="input !py-3 !pl-11 {{ $error ? '!border-red-400 !ring-4 !ring-red-100' : '' }}">
            <span x-show="busy" x-cloak class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400"><x-icon name="loader-circle" class="h-4 w-4 animate-spin"/></span>
        </div>
        <div x-show="open" x-cloak class="absolute left-0 right-0 z-30 mt-2 max-h-80 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-pop" role="listbox">
            <template x-if="results.length === 0"><p class="px-4 py-3 text-sm text-slate-500">No student found. Check the spelling or register the patient first.</p></template>
            <template x-for="(r, i) in results" :key="r.id">
                <button type="button" @click="pick(r)" @mouseenter="active = i" class="flex w-full items-center gap-3 px-4 py-2.5 text-left" :class="i === active ? 'bg-brand-50' : ''">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700" x-text="r.initials"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-slate-800" x-text="r.name"></span>
                        <span class="block truncate text-xs text-slate-500" x-text="[r.class, r.clinic_no, r.admission_no ? 'Adm ' + r.admission_no : null, r.age].filter(Boolean).join(' · ')"></span>
                    </span>
                    <span x-show="r.alert" class="rounded-full bg-red-600 px-2 py-0.5 text-[0.62rem] font-bold uppercase text-white">Alert</span>
                    <span x-show="r.open_visit" class="rounded-full bg-brand-100 px-2 py-0.5 text-[0.62rem] font-bold uppercase text-brand-700">In clinic</span>
                </button>
            </template>
        </div>
    </div>

    <div x-show="picked" x-cloak class="flex items-center gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" x-text="picked && picked.initials"></span>
        <div class="min-w-0 flex-1">
            <p class="flex items-center gap-2 truncate text-sm font-semibold text-slate-900"><span x-text="picked && picked.name"></span>
                <span x-show="picked && picked.alert" class="inline-flex items-center gap-1 rounded-full bg-red-600 px-2 py-0.5 text-[0.62rem] font-bold uppercase text-white">Medical alert</span></p>
            <p class="truncate text-xs text-slate-600" x-text="picked && [picked.class, picked.gender, picked.age, picked.residence, picked.clinic_no].filter(Boolean).join(' · ')"></p>
        </div>
        <button type="button" @click="clear()" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100">Change</button>
    </div>
    <p x-show="picked && picked.open_visit" x-cloak class="mt-2 flex items-center gap-1.5 text-xs font-medium text-amber-600"><x-icon name="triangle-alert" class="h-3.5 w-3.5"/> This student is already signed in. Continuing will open the current visit.</p>

    @if($error)<p class="mt-1 flex items-center gap-1 text-xs font-medium text-red-600"><x-icon name="circle-alert" class="h-3.5 w-3.5"/> {{ $error }}</p>
    @elseif($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
</div>
