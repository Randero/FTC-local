@php($cell = fn ($v, $param, $suffix = '') => $v->{$param} === null ? '–' : $v->{$param}.$suffix)
<div class="space-y-6">
    <x-section title="Vital-sign trend" icon="activity" subtitle="Across the last 12 recordings">
        @if($vitalRows->count() < 2)
            <x-empty icon="activity" title="Not enough readings yet">Trend charts appear once two or more sets of vital signs are recorded.</x-empty>
        @else
            <div x-data="trendChart(@js($trend))" class="relative h-80"><canvas x-ref="canvas"></canvas></div>
        @endif
    </x-section>

    <x-section title="Recorded vital signs" icon="table" :padded="false">
        @if($vitalRows->isEmpty())
            <x-empty icon="thermometer" title="No vital signs recorded"/>
        @else
            <div class="mt-4 overflow-x-auto"><table class="tbl">
                <thead><tr><th>When</th><th>Temp</th><th>BP</th><th>Pulse</th><th>Resp</th><th>SpO₂</th><th>Glucose</th><th>Pain</th><th>Weight</th></tr></thead>
                <tbody>
                @foreach($vitalRows as $v)
                    <tr>
                        <td class="whitespace-nowrap text-slate-600">{{ $v->recorded_at->format('d M Y, H:i') }}</td>
                        @foreach([['temperature_c', '°C', 'temperature_c'], ['bp', '', 'systolic'], ['pulse', '', 'pulse'], ['resp_rate', '', 'resp_rate'], ['spo2', '%', 'spo2'], ['glucose_mgdl', '', 'glucose_mgdl'], ['pain_score', '/10', 'pain_score'], ['weight_kg', ' kg', 'weight_kg']] as [$col, $suffix, $flag])
                            @php($val = $col === 'bp' ? $v->bloodPressure() : $v->{$col})
                            @php($isFlagged = $v->isFlagged($flag) || ($col === 'bp' && $v->isFlagged('diastolic')))
                            <td class="tabular-nums {{ $isFlagged ? 'font-semibold text-red-600' : '' }}">{{ $val === null ? '–' : $val.$suffix }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </x-section>
</div>
