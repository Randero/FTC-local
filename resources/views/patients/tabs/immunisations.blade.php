<x-section title="Immunisation record" icon="syringe" subtitle="Doses given at the clinic, in school campaigns, and from cards brought from home">
    @can('immunisations.manage')<x-slot:actions><x-btn :href="route('immunisations.create', ['patient' => $patient->id])" size="sm" icon="plus">Record a dose</x-btn></x-slot:actions> @endcan
    @if($patient->immunisations->isEmpty())
        <x-empty icon="syringe" title="No immunisations recorded">Upload the immunisation card under Documents, or record doses here.</x-empty>
    @else
        <div class="overflow-x-auto rounded-xl border border-slate-200"><table class="tbl">
            <thead><tr><th>Vaccine</th><th>Dose</th><th>Date given</th><th>Batch</th><th>Source</th><th>Given by</th><th>Next due</th></tr></thead>
            <tbody>
            @foreach($patient->immunisations as $i)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $i->vaccine->name }}</td>
                    <td>{{ $i->dose_number }} of {{ $i->vaccine->doses_required }}</td>
                    <td>{{ $i->given_on->format('d M Y') }}</td>
                    <td class="font-mono text-xs">{{ $i->batch_no ?? '–' }}</td>
                    <td>{{ \App\Support\Lists::immunisationSources()[$i->source] ?? $i->source }}</td>
                    <td>{{ $i->given_by_name ?? $i->giver?->name ?? '–' }}</td>
                    <td>@if($i->next_due_on)<x-badge :tone="$i->next_due_on->isPast() ? 'red' : 'amber'">{{ $i->next_due_on->format('d M Y') }}</x-badge>@else–@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-section>
