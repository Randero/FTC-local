@php($recent = $medical ? \App\Models\Visit::query()->where('patient_id', $patient->id)->with('visitDiagnoses.diagnosis')->latest('arrived_at')->limit(5)->get() : collect())
<div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
    <div class="space-y-6">
        <x-section title="Personal details" icon="id-card">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                @foreach([
                    ['Clinic number', $patient->clinic_no], ['Admission number', $patient->admission_no ?? $patient->staff_no ?? '–'],
                    ['Date of birth', $patient->date_of_birth ? $patient->date_of_birth->format('d M Y').' ('.$patient->age_label.')' : '–'],
                    ['Gender', ucfirst($patient->gender ?? '–')], ['Class', $patient->class_label], ['House', $patient->house?->name ?? '–'],
                    ['Boarding / day', ucfirst($patient->residence)], ['Hostel', $patient->hostel?->name ?? '–'], ['Session of admission', $patient->admissionSession?->name ?? '–'],
                    ['Phone', $patient->phone ?? '–'], ['Address', $patient->address ?? '–'], ['Registered', $patient->created_at->format('d M Y')],
                ] as [$k, $v])
                    <div><dt class="text-xs font-medium text-slate-400">{{ $k }}</dt><dd class="mt-0.5 font-medium text-slate-800">{{ $v }}</dd></div>
                @endforeach
            </dl>
            @if($patient->status !== 'active')
                <x-alert tone="warning" class="mt-4">Archived as <b>{{ $patient->status }}</b> on {{ $patient->archived_at?->format('d M Y') }}.@if($patient->archive_reason) {{ $patient->archive_reason }}@endif</x-alert>
            @endif
        </x-section>

        @if($medical)
        <x-section title="Recent visits" icon="stethoscope">
            <x-slot:actions><x-btn variant="ghost" size="sm" @click="tab = 'history'">Full history</x-btn></x-slot:actions>
            @if($recent->isEmpty())
                <x-empty icon="stethoscope" title="No clinic visits yet"/>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach($recent as $v)
                        @php($hidden = $v->hiddenFrom(auth()->user()))
                        <li class="flex items-center gap-3 py-3">
                            <div class="w-16 shrink-0 text-center leading-tight"><p class="text-lg font-bold text-slate-800">{{ $v->arrived_at->format('d') }}</p><p class="text-xs uppercase text-slate-400">{{ $v->arrived_at->format('M Y') }}</p></div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $hidden ? 'Restricted visit' : $v->complaint }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $hidden ? 'Visible only to named staff' : ($v->primary_diagnosis ?? 'No diagnosis recorded') }}</p>
                            </div>
                            @if($v->outcome)<x-badge :tone="\App\Support\Lists::tone($v->status)">{{ $v->outcome_label }}</x-badge>@endif
                            @unless($hidden)<x-btn :href="route('visits.show', $v)" size="xs" variant="soft">Open</x-btn>@endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-section>
        @endif
    </div>

    <div class="space-y-6">
        @if($medical)
        <x-section title="Allergies" icon="shield-alert">
            @forelse($patient->allergies as $a)
                <div class="mb-2 flex items-center gap-3 rounded-xl border px-3.5 py-2.5 {{ $a->severity === 'severe' ? 'border-red-200 bg-red-50' : 'border-slate-200 bg-slate-50/60' }}">
                    <x-badge :tone="\App\Support\Lists::tone($a->severity)">{{ ucfirst($a->severity) }}</x-badge>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $a->allergen }}</p><p class="truncate text-xs text-slate-500">{{ ucfirst($a->type) }}@if($a->reaction) · {{ $a->reaction }}@endif</p></div>
                </div>
            @empty
                <p class="rounded-xl bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800">No known allergies recorded.</p>
            @endforelse
        </x-section>

        <x-section title="Conditions and medicines" icon="heart-pulse">
            @forelse($patient->conditions->where('is_active', true) as $c)
                <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                    @if($c->is_serious)<x-icon name="triangle-alert" class="h-4 w-4 text-red-500"/>@else<x-icon name="circle-dot" class="h-4 w-4 text-slate-400"/>@endif
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $c->name }}</p><p class="text-xs text-slate-500">{{ \App\Support\Lists::conditionCategories()[$c->category] ?? $c->category }}@if($c->since_year) · since {{ $c->since_year }}@endif</p></div>
                </div>
            @empty
                <p class="mb-2 text-sm text-slate-500">No chronic conditions recorded.</p>
            @endforelse
            @foreach($patient->medications->where('is_active', true) as $m)
                <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                    <x-icon name="pill" class="h-4 w-4 text-brand-500"/>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $m->drug_name }}</p><p class="truncate text-xs text-slate-500">{{ collect([$m->dose, $m->frequency])->filter()->implode(' · ') }}</p></div>
                </div>
            @endforeach
            @if($patient->disabilities || $patient->special_needs)
                <div class="mt-3 rounded-xl bg-amber-50 px-3.5 py-3 text-sm text-amber-800">
                    @if($patient->disabilities)<p><b>Disability:</b> {{ $patient->disabilities }}</p>@endif
                    @if($patient->special_needs)<p><b>Special needs:</b> {{ $patient->special_needs }}</p>@endif
                </div>
            @endif
        </x-section>
        @endif

        <x-section title="Emergency contacts" icon="phone-call">
            @forelse($patient->guardians->where('is_emergency_contact', true) as $g)
                <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                    <x-avatar :user="null" class="h-9 w-9"/>
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $g->name }}@if($g->is_preferred) <x-badge tone="blue">Preferred</x-badge>@endif</p><p class="text-xs text-slate-500">{{ $g->relationship }}</p></div>
                    @if($g->phone)<a href="tel:{{ $g->dialNumber() }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-2.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100"><x-icon name="phone" class="h-3.5 w-3.5"/> {{ $g->phone }}</a>@endif
                </div>
            @empty
                <x-alert tone="warning">No emergency contact recorded. Add a guardian.</x-alert>
            @endforelse
        </x-section>
    </div>
</div>
