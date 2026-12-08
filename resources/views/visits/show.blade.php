@extends('layouts.app')
@section('title', 'Visit '.$visit->visit_no)
@section('crumb', 'Visit '.$visit->visit_no)

@section('content')
@php
    $user = auth()->user();
    $done = $visit->status === 'completed' || $visit->status === 'cancelled';
    $steps = [['waiting', 'Arrived', 'log-in'], ['in_triage', 'Triage', 'thermometer'], ['with_clinician', 'Consultation', 'stethoscope'], ['completed', 'Outcome', 'flag']];
    $order = ['waiting' => 0, 'in_triage' => 1, 'with_clinician' => 2, 'completed' => 3, 'cancelled' => 3];
    $at = $order[$visit->status];
    $current = $visit->currentNotes();
    $latestVitals = $visit->vitals->last();
@endphp

{{-- ------------------------------------------------------------ header --}}
<x-card class="mb-6">
    <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
        <x-patient-chip :patient="$patient" class="min-w-[14rem]"/>
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :tone="\App\Support\Lists::tone($visit->priority)" dot>{{ ucfirst($visit->priority) }}</x-badge>
            <x-badge :tone="\App\Support\Lists::tone($visit->status)">{{ \App\Support\Lists::visitStatuses()[$visit->status] }}</x-badge>
            @if($visit->isRestricted())<x-badge tone="violet"><x-icon name="lock" class="h-3 w-3"/> {{ config('clinic.restricted_categories')[$visit->restricted_category] }}</x-badge>@endif
            @if($termVisits >= $threshold)<x-badge tone="amber" title="Visits this term">Frequent visitor · {{ $termVisits }} this term</x-badge>@endif
            @if($visit->follow_up_date && ! $visit->follow_up_done_at)<x-badge tone="blue"><x-icon name="calendar-clock" class="h-3 w-3"/> Review {{ $visit->follow_up_date->format('d M') }}</x-badge>@endif
        </div>
        <dl class="ml-auto flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <div><dt class="text-xs text-slate-400">Visit</dt><dd class="font-mono text-xs font-semibold text-slate-700">{{ $visit->visit_no }}</dd></div>
            <div><dt class="text-xs text-slate-400">Arrived</dt><dd class="font-medium text-slate-700">{{ $visit->arrived_at->format('d M, H:i') }}</dd></div>
            <div><dt class="text-xs text-slate-400">{{ $done ? 'Time in clinic' : 'Waiting / in clinic' }}</dt><dd class="font-medium text-slate-700">{{ $visit->waitingMinutes() }} min</dd></div>
            <div><dt class="text-xs text-slate-400">Seen by</dt><dd class="font-medium text-slate-700">{{ $visit->attendedBy?->name ?? 'Not yet' }}</dd></div>
        </dl>
    </div>

    {{-- progress --}}
    <ol class="mt-5 grid grid-cols-4 gap-2">
        @foreach($steps as $i => [$key, $label, $icon])
            <li class="flex items-center gap-2.5 rounded-xl px-3 py-2 {{ $i <= $at ? 'bg-brand-50 text-brand-700' : 'bg-slate-50 text-slate-400' }}">
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $i < $at || ($i === 3 && $done) ? 'bg-brand-600 text-white' : ($i === $at ? 'bg-brand-600 text-white ring-4 ring-brand-100' : 'bg-slate-200 text-slate-400') }}"><x-icon :name="$i < $at || ($i === 3 && $done) ? 'check' : $icon" class="h-3.5 w-3.5"/></span>
                <span class="hidden text-sm font-semibold sm:block">{{ $label }}</span>
            </li>
        @endforeach
    </ol>
</x-card>

@if($visit->complaint)
<div class="mb-6 flex items-start gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-card">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon name="message-square-text" class="h-[1.1rem] w-[1.1rem]"/></span>
    <div class="min-w-0">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Presenting complaint · {{ \App\Support\Lists::sentBy()[$visit->sent_by] }}{{ $visit->sent_by_name ? ' ('.$visit->sent_by_name.')' : '' }}</p>
        <p class="mt-0.5 text-base font-semibold text-slate-900">{{ $visit->complaint }}</p>
        @if($visit->complaint_details)<p class="mt-0.5 text-sm text-slate-600">{{ $visit->complaint_details }}</p>@endif
    </div>
</div>
@endif

<div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
    <div class="min-w-0 space-y-6">

        {{-- ====================================================== triage --}}
        <section id="triage" class="scroll-mt-24">
        <x-section title="Triage and vital signs" icon="thermometer" subtitle="Warnings appear when a value is outside the normal range for the student's age">
            @if($latestVitals)
                <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-8">
                    @foreach([['Temp', $latestVitals->temperature_c, '°C', 'temperature_c'], ['BP', $latestVitals->bloodPressure(), '', 'systolic'], ['Pulse', $latestVitals->pulse, '', 'pulse'], ['Resp', $latestVitals->resp_rate, '', 'resp_rate'], ['SpO₂', $latestVitals->spo2, '%', 'spo2'], ['Glucose', $latestVitals->glucose_mgdl, '', 'glucose_mgdl'], ['Pain', $latestVitals->pain_score, '/10', 'pain_score'], ['Weight', $latestVitals->weight_kg, 'kg', 'weight_kg']] as [$l, $val, $u, $flag])
                        @php($bad = $latestVitals->isFlagged($flag) || ($flag === 'systolic' && $latestVitals->isFlagged('diastolic')))
                        <div class="rounded-xl border px-3 py-2 {{ $bad ? 'border-red-300 bg-red-50' : 'border-slate-200 bg-slate-50/60' }}">
                            <p class="text-[0.68rem] font-semibold uppercase tracking-wide {{ $bad ? 'text-red-600' : 'text-slate-400' }}">{{ $l }}</p>
                            <p class="text-base font-bold tabular-nums {{ $bad ? 'text-red-700' : 'text-slate-800' }}">{{ $val ?? '–' }}<span class="ml-0.5 text-xs font-medium text-slate-400">{{ $val !== null ? $u : '' }}</span></p>
                        </div>
                    @endforeach
                </div>
                @if($latestVitals->flags)
                    <x-alert :tone="\App\Services\VitalsService::isCritical($latestVitals->only(['temperature_c', 'spo2', 'glucose_mgdl', 'pain_score'])) ? 'danger' : 'warning'" title="Outside the normal range" class="mb-4">
                        <ul class="list-inside list-disc">@foreach($latestVitals->flags as $f)<li>{{ $f['message'] }}</li>@endforeach</ul>
                    </x-alert>
                @endif
                <p class="mb-4 text-xs text-slate-400">Recorded {{ $latestVitals->recorded_at->format('H:i') }} by {{ $latestVitals->recorder?->name }}@if($visit->vitals->count() > 1) · {{ $visit->vitals->count() }} sets this visit @endif</p>
            @endif

            @can('visits.triage')
            @unless($done)
            <form method="POST" action="{{ route('visits.vitals.store', $visit) }}" x-data="vitalsForm({ ranges: @js($ranges), weight: {{ $patient->weight_kg ?? 'null' }}, height: {{ $patient->height_cm ?? 'null' }} })" class="rounded-2xl bg-slate-50/70 p-4">
                @csrf
                <p class="mb-3 text-sm font-semibold text-slate-700">{{ $latestVitals ? 'Record another set' : 'Record vital signs' }}</p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-5">
                    @include('visits._vital-input', ['param' => 'temperature_c', 'label' => 'Temperature', 'unit' => '°C', 'step' => '0.1', 'min' => 30, 'max' => 45])
                    <div class="col-span-2 grid grid-cols-2 gap-3">
                        @include('visits._vital-input', ['param' => 'systolic', 'label' => 'BP systolic', 'unit' => 'mmHg', 'min' => 40, 'max' => 260])
                        @include('visits._vital-input', ['param' => 'diastolic', 'label' => 'BP diastolic', 'unit' => 'mmHg', 'min' => 20, 'max' => 160])
                    </div>
                    @include('visits._vital-input', ['param' => 'pulse', 'label' => 'Pulse', 'unit' => 'bpm', 'min' => 20, 'max' => 260])
                    @include('visits._vital-input', ['param' => 'resp_rate', 'label' => 'Resp. rate', 'unit' => '/min', 'min' => 4, 'max' => 80])
                    @include('visits._vital-input', ['param' => 'spo2', 'label' => 'SpO₂', 'unit' => '%', 'min' => 50, 'max' => 100])
                    @include('visits._vital-input', ['param' => 'glucose_mgdl', 'label' => 'Blood glucose', 'unit' => 'mg/dL', 'step' => '0.1'])
                    @include('visits._vital-input', ['param' => 'pain_score', 'label' => 'Pain score', 'unit' => '0–10', 'min' => 0, 'max' => 10])
                    <div>
                        <label class="mb-1 flex justify-between text-xs font-semibold text-slate-600"><span>Weight</span><span class="font-normal text-slate-400">kg</span></label>
                        <input type="number" name="weight_kg" step="0.1" x-model="w" class="input tabular-nums" placeholder="–">
                        <p class="mt-1 min-h-[1rem] text-[0.7rem] text-slate-400" x-show="bmi" x-cloak>BMI <b x-text="bmi"></b></p>
                    </div>
                    <div>
                        <label class="mb-1 flex justify-between text-xs font-semibold text-slate-600"><span>Height</span><span class="font-normal text-slate-400">cm</span></label>
                        <input type="number" name="height_cm" step="0.1" x-model="h" class="input tabular-nums" placeholder="–">
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <p class="flex items-center gap-1.5 text-xs font-medium text-red-600" x-show="any" x-cloak><x-icon name="triangle-alert" class="h-3.5 w-3.5"/> Some readings are outside the normal range for this student's age.</p>
                    <x-btn type="submit" icon="save" class="ml-auto">Save vital signs</x-btn>
                </div>
            </form>
            @endunless
            @endcan

            @if($visit->vitals->count() > 1)
                <details class="mt-4"><summary class="cursor-pointer text-sm font-medium text-slate-500 hover:text-brand-600">Earlier readings this visit</summary>
                    <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200"><table class="tbl tbl-compact"><thead><tr><th>Time</th><th>Temp</th><th>BP</th><th>Pulse</th><th>Resp</th><th>SpO₂</th><th>Glucose</th><th>Pain</th></tr></thead><tbody>
                    @foreach($visit->vitals->reverse() as $v)
                        <tr><td>{{ $v->recorded_at->format('H:i') }}</td><td class="{{ $v->isFlagged('temperature_c') ? 'font-semibold text-red-600' : '' }}">{{ $v->temperature_c ?? '–' }}</td><td class="{{ $v->isFlagged('systolic') ? 'font-semibold text-red-600' : '' }}">{{ $v->bloodPressure() ?? '–' }}</td><td>{{ $v->pulse ?? '–' }}</td><td>{{ $v->resp_rate ?? '–' }}</td><td>{{ $v->spo2 ?? '–' }}</td><td>{{ $v->glucose_mgdl ?? '–' }}</td><td>{{ $v->pain_score ?? '–' }}</td></tr>
                    @endforeach
                    </tbody></table></div>
                </details>
            @endif
        </x-section>
        </section>

        {{-- ================================================= consultation --}}
        <section id="consultation" class="scroll-mt-24" x-data="{ n: {} }">
        <x-section title="Consultation notes" icon="notebook-pen" subtitle="History, examination and SOAP notes. Notes are never overwritten: corrections are added as amendments.">
            @if($current->isEmpty() && $visit->notes->isEmpty())
                @if($user->can('visits.consult') && ! $done)
                    <form method="POST" action="{{ route('visits.notes.store', $visit) }}" class="space-y-4">@csrf
                        @include('visits._note-fields')
                        <x-btn type="submit" icon="save">Save consultation note</x-btn>
                    </form>
                @else
                    <x-empty icon="notebook-pen" title="No notes written"/>
                @endif
            @else
                <div class="space-y-4">
                    @foreach($visit->notes->whereNull('superseded_at') as $note)
                        <article class="rounded-2xl border border-slate-200 p-4">
                            <header class="mb-3 flex flex-wrap items-center gap-2">
                                <x-avatar :user="$note->author" class="h-8 w-8"/>
                                <div class="mr-auto leading-tight"><p class="text-sm font-semibold text-slate-800">{{ $note->author->name }}</p><p class="text-xs text-slate-500">{{ $note->created_at->format('d M Y, H:i') }}</p></div>
                                <x-badge :tone="$note->kind === 'doctor' ? 'violet' : 'blue'">{{ $note->kind === 'doctor' ? 'Doctor' : 'Nurse' }}</x-badge>
                                @if($note->isAmendment())<x-badge tone="amber">Amendment</x-badge>@endif
                                @if($note->reviewed_at)<x-badge tone="green" dot title="{{ $note->review_comment }}">Reviewed by {{ $note->reviewer?->name }}</x-badge>@endif
                                @if($user->can('visits.consult') && ! $done)
                                    <x-btn size="xs" variant="secondary" icon="pencil-line" @click="n = @js($note->only(['id', 'history', 'examination', 'subjective', 'objective', 'assessment', 'plan'])); $dispatch('open-modal', 'amend-note')">Amend</x-btn>
                                @endif
                                @if($user->can('visits.review') && ! $note->reviewed_at && $note->author_id !== $user->id)
                                    <form method="POST" action="{{ route('notes.review', $note) }}">@csrf<x-btn type="submit" size="xs" variant="soft" icon="badge-check">Review and sign</x-btn></form>
                                @endif
                            </header>
                            @if($note->isAmendment())<p class="mb-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"><b>Reason for amendment:</b> {{ $note->amendment_reason }}</p>@endif
                            <dl class="grid gap-x-6 gap-y-3 text-sm md:grid-cols-2">
                                @foreach(['history' => 'History', 'examination' => 'Examination', 'subjective' => 'S: Subjective', 'objective' => 'O: Objective', 'assessment' => 'A: Assessment', 'plan' => 'P: Plan'] as $f => $label)
                                    @if($note->{$f})<div class="{{ in_array($f, ['history', 'examination']) ? '' : '' }}"><dt class="text-[0.7rem] font-bold uppercase tracking-wide text-slate-400">{{ $label }}</dt><dd class="mt-0.5 whitespace-pre-line text-slate-700">{{ $note->{$f} }}</dd></div>@endif
                                @endforeach
                            </dl>
                        </article>
                    @endforeach

                    @if($visit->notes->whereNotNull('superseded_at')->isNotEmpty())
                        <details><summary class="cursor-pointer text-sm font-medium text-slate-500 hover:text-brand-600">Earlier versions kept for the record ({{ $visit->notes->whereNotNull('superseded_at')->count() }})</summary>
                            <div class="mt-2 space-y-2">
                                @foreach($visit->notes->whereNotNull('superseded_at') as $old)
                                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-3 text-xs text-slate-600">
                                        <p class="mb-1 font-semibold text-slate-500">{{ $old->author->name }} · {{ $old->created_at->format('d M Y, H:i') }} · superseded {{ $old->superseded_at->format('d M, H:i') }}</p>
                                        @foreach(['history', 'examination', 'subjective', 'objective', 'assessment', 'plan'] as $f)@if($old->{$f})<p><b class="capitalize">{{ $f }}:</b> {{ $old->{$f} }}</p>@endif @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    @if($user->can('visits.consult') && ! $done)
                        <details class="rounded-2xl bg-slate-50/70 p-4"><summary class="cursor-pointer text-sm font-semibold text-brand-700">Add another note (progress note, doctor's review)</summary>
                            <form method="POST" action="{{ route('visits.notes.store', $visit) }}" class="mt-4 space-y-4">@csrf @include('visits._note-fields')<x-btn type="submit" icon="save">Save note</x-btn></form>
                        </details>
                    @endif
                </div>
            @endif
        </x-section>

        <x-modal name="amend-note" title="Amend this note" icon="pencil-line" wide>
            <form method="POST" :action="'{{ url('notes') }}/' + n.id + '/amend'" class="space-y-4">
                @csrf
                <x-alert tone="info">The original stays in the record. Your corrected version is saved as a new entry and marked as an amendment.</x-alert>
                @include('visits._note-fields', ['model' => 'n'])
                <x-field label="Reason for the amendment" name="amendment_reason" required placeholder="e.g. Temperature entered wrongly in the objective section"/>
                <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save amendment</x-btn></div>
            </form>
        </x-modal>
        </section>

        {{-- ===================================================== diagnosis --}}
        <section id="diagnosis" class="scroll-mt-24">
        <x-section title="Diagnosis" icon="clipboard-list" subtitle="ICD-10 coded. Common school diagnoses are one tap away.">
            <div class="mb-4 flex flex-wrap gap-2">
                @forelse($visit->visitDiagnoses as $vd)
                    <span class="inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm {{ $vd->type === 'primary' ? 'border-brand-300 bg-brand-50 text-brand-800' : 'border-slate-200 bg-slate-50 text-slate-700' }}">
                        @if($vd->diagnosis->code)<span class="font-mono text-xs font-semibold opacity-70">{{ $vd->diagnosis->code }}</span>@endif
                        <b class="font-semibold">{{ $vd->diagnosis->name }}</b>
                        <span class="text-[0.65rem] font-bold uppercase opacity-60">{{ $vd->type }}</span>
                        @if($user->can('visits.consult') && ! $done)
                            <form method="POST" action="{{ route('visits.diagnoses.destroy', $vd) }}" data-confirm="Remove this diagnosis from the visit?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded p-0.5 opacity-50 hover:bg-red-100 hover:text-red-600 hover:opacity-100" aria-label="Remove"><x-icon name="x" class="h-3.5 w-3.5"/></button></form>
                        @endif
                    </span>
                @empty
                    <p class="text-sm text-slate-500">No diagnosis recorded yet.</p>
                @endforelse
            </div>
            @if($user->can('visits.consult') && ! $done)
            <form method="POST" action="{{ route('visits.diagnoses.store', $visit) }}" x-data="quickSearch({ items: @js($diagnoses) })" @click.outside="open = false" class="space-y-3">
                @csrf <input type="hidden" name="diagnosis_id" x-ref="id">
                <div class="flex flex-wrap gap-1.5">
                    @foreach($diagnoses->where('is_common', true)->take(14) as $d)
                        <button type="button" @click="$refs.id.value = {{ $d->id }}; $el.closest('form').submit()" class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700">{{ $d->name }}</button>
                    @endforeach
                </div>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/>
                    <input type="text" x-model="q" @focus="open = true" @input="open = true" placeholder="Search all diagnoses by name or ICD-10 code (e.g. B50 or malaria)" class="input !pl-10" autocomplete="off">
                    <ul x-show="open" x-cloak class="absolute left-0 right-0 z-20 mt-1 max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-pop">
                        <template x-for="r in results" :key="r.id"><li><button type="button" @click="$refs.id.value = r.id; $el.closest('form').submit()" class="flex w-full items-center gap-3 px-4 py-2 text-left text-sm hover:bg-brand-50"><span class="w-14 shrink-0 font-mono text-xs text-slate-400" x-text="r.code"></span><span class="text-slate-800" x-text="r.name"></span></button></li></template>
                        <li x-show="results.length === 0" class="px-4 py-3 text-sm text-slate-500">No match.</li>
                    </ul>
                </div>
            </form>
            @endif
        </x-section>
        </section>

        {{-- =================================================== laboratory --}}
        @can('lab.view')
        <section id="laboratory" class="scroll-mt-24">
            <x-section title="Laboratory" icon="flask-conical">
                @if($user->can('lab.request') && ! $done)<x-slot:actions><x-btn :href="route('lab.create', ['patient' => $patient->id, 'visit' => $visit->id])" size="sm" icon="plus">Order tests</x-btn></x-slot:actions> @endif
                @forelse($visit->labRequests as $lr)
                    <a href="{{ route('lab.show', $lr) }}" class="mb-2 block rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 transition hover:bg-white">
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">{{ $lr->items->pluck('test.name')->implode(', ') }}</p><p class="text-xs text-slate-500">{{ $lr->request_no }} · {{ $lr->requested_at->format('H:i') }} · {{ $lr->requester->name }}</p></div>
                            <x-badge :tone="$lr->status === 'completed' ? 'green' : ($lr->status === 'cancelled' ? 'slate' : 'amber')" dot>{{ ['requested' => 'Waiting', 'collected' => 'Sample taken', 'completed' => 'Results ready', 'cancelled' => 'Cancelled'][$lr->status] }}</x-badge>
                        </div>
                        @if($lr->items->contains(fn ($i) => $i->resulted_at))
                            <div class="mt-2 flex flex-wrap gap-1.5">@foreach($lr->items->filter(fn ($i) => $i->resulted_at) as $i)<x-badge :tone="$i->isAbnormal() ? 'red' : 'green'">{{ $i->test->name }}: {{ $i->result_value }}{{ $i->test->unit ? ' '.$i->test->unit : '' }}</x-badge>@endforeach</div>
                        @endif
                    </a>
                @empty
                    <p class="text-sm text-slate-500">No laboratory tests ordered for this visit.</p>
                @endforelse
            </x-section>
        </section>
        @endcan

        {{-- =================================================== tests + treatment --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section id="tests" class="scroll-mt-24">
            <x-section title="Rapid tests" icon="test-tube-diagonal">
                @if($user->can('visits.consult') && ! $done)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-test')">Add test</x-btn></x-slot:actions> @endif
                @forelse($visit->rapidTests as $t)
                    <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">{{ $t->test_label }}</p><p class="truncate text-xs text-slate-500">{{ $t->performed_at->format('H:i') }} · {{ $t->performer?->name }}@if($t->notes) · {{ $t->notes }}@endif</p></div>
                        <x-badge :tone="\App\Support\Lists::tone($t->result)" dot>{{ $t->result === 'value' ? $t->result_value : ucfirst($t->result) }}</x-badge>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No tests done.</p>
                @endforelse
            </x-section>
            </section>

            <section id="treatment" class="scroll-mt-24">
            <x-section title="Treatment given" icon="bandage">
                @if($user->can('visits.consult') && ! $done)<x-slot:actions><x-btn size="sm" icon="plus" @click="$dispatch('open-modal', 'add-treatment')">Add</x-btn></x-slot:actions> @endif
                @forelse($visit->treatments as $t)
                    <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">{{ $t->description }}</p><p class="text-xs text-slate-500">{{ $t->given_at->format('H:i') }} · {{ $t->giver?->name }}</p></div>
                        <x-badge>{{ \App\Support\Lists::treatmentTypes()[$t->type] ?? $t->type }}</x-badge>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Nothing recorded yet.</p>
                @endforelse
            </x-section>
            </section>
        </div>

        {{-- ================================================== prescriptions --}}
        <section id="prescriptions" class="scroll-mt-24">
        <x-section title="Prescriptions and drugs" icon="pill" subtitle="Allergy, duplicate and weight-based dose checks run while prescribing">
            @if($user->can('prescriptions.create') && ! $done)<x-slot:actions><x-btn :href="route('visits.prescribe', $visit)" size="sm" icon="plus">Prescribe</x-btn></x-slot:actions> @endif
            @forelse($visit->prescriptions as $rx)
                <div class="mb-3 overflow-hidden rounded-2xl border border-slate-200">
                    <div class="flex flex-wrap items-center gap-3 bg-slate-50/70 px-4 py-2.5">
                        <a href="{{ route('prescriptions.show', $rx) }}" class="font-mono text-xs font-semibold text-slate-700 hover:text-brand-600">{{ $rx->rx_no }}</a>
                        <span class="text-xs text-slate-500">{{ $rx->prescriber->name }} · {{ $rx->created_at->format('H:i') }}</span>
                        <x-badge :tone="\App\Support\Lists::tone($rx->status)" dot class="ml-auto">{{ ucfirst($rx->status) }}</x-badge>
                        <x-btn :href="route('prescriptions.print', $rx)" size="xs" variant="ghost" icon="printer">Print</x-btn>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach($rx->items as $pi)
                            <li class="flex items-center gap-3 px-4 py-2.5 text-sm">
                                <span class="min-w-0 flex-1"><b class="text-slate-800">{{ $pi->item->display_name }}</b><span class="block text-xs text-slate-500">{{ $pi->directions() }}</span></span>
                                <span class="text-xs tabular-nums text-slate-500">{{ rtrim(rtrim(number_format($pi->quantity_dispensed, 2), '0'), '.') }} / {{ rtrim(rtrim(number_format($pi->quantity, 2), '0'), '.') }} {{ $pi->item->unit }}</span>
                                <x-badge :tone="\App\Support\Lists::tone($pi->status)">{{ ucfirst($pi->status) }}</x-badge>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="text-sm text-slate-500">No drugs prescribed for this visit.</p>
            @endforelse
        </x-section>
        </section>

        {{-- ======================================================== outcome --}}
        <section id="outcome" class="scroll-mt-24">
        <x-section title="Outcome and follow-up" icon="flag">
            @if($done)
                <div class="flex flex-wrap items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $visit->status === 'cancelled' ? 'bg-slate-100 text-slate-500' : 'bg-emerald-50 text-emerald-600' }}"><x-icon :name="$visit->status === 'cancelled' ? 'ban' : 'circle-check'" class="h-6 w-6"/></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold text-slate-900">{{ $visit->status === 'cancelled' ? 'Cancelled' : $visit->outcome_label }}</p>
                        <p class="text-sm text-slate-500">Completed {{ $visit->completed_at?->format('d M Y, H:i') }}@if($visit->outcome_notes) · {{ $visit->outcome_notes }}@endif</p>
                        @if($visit->follow_up_date)<p class="mt-1 text-sm text-slate-600"><x-icon name="calendar-clock" class="mr-1 inline h-4 w-4 text-brand-500"/>Review on <b>{{ $visit->follow_up_date->format('l, d M Y') }}</b>@if($visit->follow_up_notes) · {{ $visit->follow_up_notes }}@endif @if($visit->follow_up_done_at)<x-badge tone="green">Done</x-badge>@endif</p>@endif
                    </div>
                    @if($visit->status === 'completed' && $user->can('visits.consult'))
                        <form method="POST" action="{{ route('visits.reopen', $visit) }}" data-confirm="Reopen this visit to add more information?" data-confirm-label="Reopen" data-confirm-tone="primary">@csrf<x-btn type="submit" variant="secondary" icon="rotate-ccw">Reopen visit</x-btn></form>
                    @endif
                </div>
            @elseif($user->can('visits.outcome'))
                <form method="POST" action="{{ route('visits.outcome', $visit) }}" x-data="{ outcome: '{{ old('outcome', '') }}' }" class="space-y-4">
                    @csrf
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach([['returned_to_class', 'Back to class', 'school', 'green'], ['rest_in_hostel', 'Rest in hostel', 'house', 'blue'], ['admitted', 'Admit to sick bay', 'bed-double', 'violet'], ['sent_home', 'Send home', 'door-open', 'amber'], ['referred', 'Refer to hospital', 'ambulance', 'red']] as [$k, $label, $ic, $tone])
                            <label class="cursor-pointer">
                                <input type="radio" name="outcome" value="{{ $k }}" x-model="outcome" class="peer sr-only" required>
                                <span class="flex h-full flex-col items-center gap-2 rounded-xl border border-slate-200 px-3 py-4 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-checked:ring-4 peer-checked:ring-brand-100"><x-icon :name="$ic" class="h-6 w-6"/>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <div class="grid gap-4 md:grid-cols-3">
                        <x-field label="Advice / notes" name="outcome_notes" type="textarea" :rows="2" placeholder="Advice given to the student or parent"/>
                        <x-field label="Review on (follow-up date)" name="follow_up_date" type="date" :min="today()->toDateString()" hint="A reminder appears if the student does not return"/>
                        <x-field label="Follow-up instruction" name="follow_up_notes" placeholder="e.g. Come back if fever returns"/>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-slate-500" x-show="outcome === 'admitted'" x-cloak>You will choose a bed next.</p>
                        <p class="text-xs text-slate-500" x-show="outcome === 'referred'" x-cloak>You will complete the referral letter next.</p>
                        <x-btn type="submit" icon="circle-check" class="ml-auto !py-3">Complete visit</x-btn>
                    </div>
                </form>
            @endif
        </x-section>
        </section>
    </div>

    {{-- ===================================================== side column --}}
    <aside class="min-w-0 space-y-6 xl:sticky xl:top-24 xl:self-start">
        @if($visit->admission)
            <a href="{{ route('sickbay.show', $visit->admission) }}" class="flex items-center gap-3 rounded-2xl border border-violet-200 bg-violet-50 p-4 text-violet-900 shadow-card"><x-icon name="bed-double" class="h-6 w-6"/><span class="text-sm"><b>In sick bay</b><br>{{ $visit->admission->bed?->ward?->name }} · bed {{ $visit->admission->bed?->label }}</span><x-icon name="chevron-right" class="ml-auto h-4 w-4"/></a>
        @endif
        @if($visit->referral)
            <a href="{{ route('referrals.show', $visit->referral) }}" class="flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-card"><x-icon name="ambulance" class="h-6 w-6"/><span class="text-sm"><b>Referred</b><br>{{ $visit->referral->hospital->name }}</span><x-icon name="chevron-right" class="ml-auto h-4 w-4"/></a>
        @endif

        <x-section title="Quick actions" icon="zap">
            <div class="grid gap-2">
                @can('visits.outcome')<x-btn variant="secondary" icon="file-text" class="!justify-start" @click="$dispatch('open-modal', 'excuse')">Excuse slip</x-btn>@endcan
                @can('contacts.manage')<x-btn variant="secondary" icon="phone-call" class="!justify-start" @click="$dispatch('open-modal', 'contact')">Contact parent</x-btn>@endcan
                @if(! $visit->admission && $user->can('sickbay.manage') && ! $done)<x-btn :href="route('sickbay.admit', ['visit' => $visit->id])" variant="secondary" icon="bed-double" class="!justify-start">Admit to sick bay</x-btn>@endif
                @if(! $visit->referral && $user->can('referrals.manage'))<x-btn :href="route('referrals.create', ['visit' => $visit->id])" variant="secondary" icon="ambulance" class="!justify-start">Refer to hospital</x-btn>@endif
                @can('incidents.manage')<x-btn :href="route('incidents.create', ['visit' => $visit->id])" variant="secondary" icon="triangle-alert" class="!justify-start">Injury / incident report</x-btn>@endcan
                @can('emergencies.manage')<x-btn :href="route('emergencies.create', ['patient' => $patient->id, 'visit' => $visit->id])" variant="secondary" icon="siren" class="!justify-start">Record an emergency</x-btn>@endcan
                @can('immunisations.manage')<x-btn :href="route('immunisations.create', ['patient' => $patient->id])" variant="secondary" icon="syringe" class="!justify-start">Record a vaccine</x-btn>@endcan
                @if($visit->isOpen() && $user->can('visits.triage'))
                    <form method="POST" action="{{ route('visits.priority', $visit) }}" class="flex gap-2">@csrf @method('PUT')
                        <select name="priority" class="input !py-2">@foreach(\App\Support\Lists::priorities() as $k => $l)<option value="{{ $k }}" @selected($visit->priority === $k)>{{ $l }}</option>@endforeach</select>
                        <x-btn type="submit" variant="soft" size="sm">Set</x-btn>
                    </form>
                @endif
                @if($visit->isOpen() && $user->can('visits.create'))
                    <form method="POST" action="{{ route('visits.cancel', $visit) }}" data-confirm="Cancel this visit? Use this only if the student left or was signed in by mistake." data-confirm-label="Cancel visit">@csrf<x-btn type="submit" variant="ghost" icon="ban" class="w-full !justify-start text-red-600">Cancel visit</x-btn></form>
                @endif
            </div>
        </x-section>

        @if($canMedical)
        <x-section title="Patient at a glance" icon="user-round">
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Age / gender</dt><dd class="font-medium text-slate-800">{{ $patient->age_label }} · {{ ucfirst($patient->gender) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Weight / height</dt><dd class="font-medium text-slate-800">{{ $patient->weight_kg ?? '–' }} kg · {{ $patient->height_cm ?? '–' }} cm</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Blood group / genotype</dt><dd class="font-medium text-slate-800">{{ $patient->blood_group ?? '–' }} · {{ $patient->genotype ?? '–' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Residence</dt><dd class="font-medium text-slate-800">{{ ucfirst($patient->residence) }}{{ $patient->hostel ? ' · '.$patient->hostel->name : '' }}</dd></div>
            </dl>
            <div class="mt-3 border-t border-slate-100 pt-3">
                <p class="mb-1.5 text-xs font-semibold uppercase tracking-wide text-slate-400">Allergies</p>
                @forelse($patient->allergies as $a)<span class="mb-1 mr-1 inline-flex"><x-badge :tone="\App\Support\Lists::tone($a->severity)" dot>{{ $a->allergen }}</x-badge></span>@empty<p class="text-sm text-emerald-600">None known</p>@endforelse
                @if($patient->conditions->where('is_active', true)->isNotEmpty())
                    <p class="mb-1.5 mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Conditions</p>
                    @foreach($patient->conditions->where('is_active', true) as $c)<span class="mb-1 mr-1 inline-flex"><x-badge :tone="$c->is_serious ? 'red' : 'slate'">{{ $c->name }}</x-badge></span>@endforeach
                @endif
                @if($patient->medications->where('is_active', true)->isNotEmpty())
                    <p class="mb-1.5 mt-3 text-xs font-semibold uppercase tracking-wide text-slate-400">On long-term medicine</p>
                    @foreach($patient->medications->where('is_active', true) as $m)<span class="mb-1 mr-1 inline-flex"><x-badge tone="blue">{{ $m->drug_name }}</x-badge></span>@endforeach
                @endif
            </div>
            <x-btn :href="route('patients.show', $patient)" variant="ghost" size="sm" icon="external-link" class="mt-3 w-full">Full patient record</x-btn>
        </x-section>
        @endif

        <x-section title="Guardians" icon="phone">
            @forelse($patient->guardians as $g)
                <div class="mb-2 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5">
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-slate-800">{{ $g->name }}</p><p class="text-xs text-slate-500">{{ $g->relationship }}@if($g->is_preferred) · preferred @endif</p></div>
                    @if($g->phone)<a href="tel:{{ $g->dialNumber() }}" class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-white shadow-brand" title="{{ $g->phone }}"><x-icon name="phone" class="h-4 w-4"/></a>@endif
                </div>
            @empty
                <x-alert tone="warning">No guardian on file.</x-alert>
            @endforelse
            <div id="contacts" class="scroll-mt-24">
                @foreach($visit->parentContacts->take(3) as $c)
                    <p class="mt-2 border-t border-slate-100 pt-2 text-xs text-slate-500"><x-icon name="message-circle" class="mr-1 inline h-3.5 w-3.5"/> {{ \App\Support\Lists::contactMethods()[$c->method] }} to {{ $c->guardian?->name ?? 'guardian' }} · {{ $c->contacted_at->format('H:i') }} · {{ $c->outcome ?? $c->purpose }}</p>
                @endforeach
            </div>
        </x-section>

        @if($visit->excuseSlips->isNotEmpty())
        <x-section title="Excuse slips" icon="file-text">
            @foreach($visit->excuseSlips as $s)
                <a href="{{ route('excuse-slips.print', $s) }}" class="mb-1.5 flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"><span><b class="text-slate-800">{{ \App\Support\Lists::excuseTypes()[$s->type] }}</b><span class="block text-xs text-slate-500">{{ $s->from_date->format('d M') }} to {{ $s->to_date->format('d M') }}</span></span><x-icon name="printer" class="h-4 w-4 text-slate-400"/></a>
            @endforeach
        </x-section>
        @endif

        @if($canMedical && $previous->isNotEmpty())
        <x-section title="Previous visits" icon="history">
            <ul class="divide-y divide-slate-100">
                @foreach($previous as $p)
                    @php($hid = $p->hiddenFrom($user))
                    <li class="py-2"><div class="flex items-baseline justify-between gap-2"><p class="truncate text-sm font-medium text-slate-800">{{ $hid ? 'Restricted visit' : ($p->primary_diagnosis ?? $p->complaint) }}</p><span class="shrink-0 text-xs text-slate-400">{{ $p->arrived_at->format('d M y') }}</span></div>@unless($hid)<a href="{{ route('visits.show', $p) }}" class="text-xs text-brand-600 hover:underline">Open</a>@endunless</li>
                @endforeach
            </ul>
        </x-section>
        @endif
    </aside>
</div>

{{-- ============================================================== modals --}}
@if($user->can('visits.consult'))
<x-modal name="add-test" title="Record a rapid test" icon="test-tube-diagonal">
    <form method="POST" action="{{ route('visits.tests.store', $visit) }}" class="space-y-4" x-data="{ result: 'negative' }">@csrf <input type="hidden" name="_modal" value="add-test">
        <x-field label="Test" name="test" type="select" :options="\App\Support\Lists::rapidTests()" required/>
        <x-field label="Result" name="result" type="select" :options="\App\Support\Lists::testResults()" x-model="result" required/>
        <div x-show="result === 'value'" x-cloak><x-field label="Value" name="result_value" placeholder="e.g. 5.6 mmol/L, protein +"/></div>
        <x-field label="Notes" name="notes"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save result</x-btn></div>
    </form>
</x-modal>
<x-modal name="add-treatment" title="Record treatment given" icon="bandage">
    <form method="POST" action="{{ route('visits.treatments.store', $visit) }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="add-treatment">
        <x-field label="Type" name="type" type="select" :options="\App\Support\Lists::treatmentTypes()" required/>
        <x-field label="What was done" name="description" required placeholder="e.g. Wound cleaned with saline and dressed; tetanus toxoid 0.5 mL IM"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save</x-btn></div>
    </form>
</x-modal>
@endif

@can('visits.outcome')
<x-modal name="excuse" title="Excuse slip" icon="file-text">
    <form method="POST" action="{{ route('visits.excuse.store', $visit) }}" class="space-y-4">@csrf <input type="hidden" name="_modal" value="excuse">
        <x-field label="Excused from" name="type" type="select" :options="\App\Support\Lists::excuseTypes()" required/>
        <div class="grid grid-cols-2 gap-4"><x-field label="From" name="from_date" type="date" :value="today()->toDateString()" required/><x-field label="To" name="to_date" type="date" :value="today()->toDateString()" required/></div>
        <x-field label="Reason shown to teachers" name="reason" placeholder="Medical: seen at the school clinic" hint="Keep this general. The diagnosis is never printed."/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="printer">Create and print</x-btn></div>
    </form>
</x-modal>
@endcan

@can('contacts.manage')
<x-modal name="contact" title="Log contact with a parent or guardian" icon="phone-call" wide>
    <form method="POST" action="{{ route('visits.contacts.store', $visit) }}" class="space-y-4" x-data="{ msg: '' }">@csrf <input type="hidden" name="_modal" value="contact">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field label="Who was contacted" name="guardian_id" type="select" :options="$patient->guardians->mapWithKeys(fn ($g) => [$g->id => $g->name.' ('.$g->relationship.') '.$g->phone])->all()" optionsPlaceholder="Choose guardian…"/>
            <x-field label="How" name="method" type="select" :options="\App\Support\Lists::contactMethods()" required/>
        </div>
        <x-field label="Purpose" name="purpose" placeholder="Student unwell, sent home, admitted…"/>
        <div>
            <label class="mb-1.5 block text-sm font-medium text-slate-700">Message / what was said</label>
            <textarea name="message" rows="3" x-model="msg" class="input"></textarea>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                <button type="button" @click="msg = 'Good day. {{ $patient->first_name }} was seen at the school clinic today and is being treated. Please call the clinic for details.'" class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-700">Seen at clinic</button>
                <button type="button" @click="msg = '{{ $patient->first_name }} is unwell and needs to go home. Please come to the school to pick them up.'" class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-700">Come and pick up</button>
                <button type="button" @click="msg = '{{ $patient->first_name }} has been admitted to the school sick bay for observation. We will keep you updated.'" class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-600 hover:bg-brand-50 hover:text-brand-700">Admitted</button>
            </div>
        </div>
        <x-field label="Outcome of the contact" name="outcome" placeholder="Spoke to mother; she is on her way"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="save">Save contact</x-btn></div>
    </form>
</x-modal>
@endcan
@endsection
