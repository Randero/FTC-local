{{-- Shared report body: stats, charts (screen only) and sections --}}
@if(! empty($report['stats']))
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 print:grid-cols-4">
        @foreach($report['stats'] as [$label, $value])
            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 px-4 py-3"><p class="text-[0.7rem] font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p><p class="mt-0.5 break-words font-display text-xl font-bold tabular-nums text-slate-900">{{ $value }}</p></div>
        @endforeach
    </div>
@endif

@unless($printing ?? false)
    @foreach($report['charts'] ?? [] as $chart)
        <x-card class="no-print mb-5"><h3 class="mb-3 text-sm font-semibold text-slate-900">{{ $chart['title'] }}</h3><x-chart :spec="$chart['spec']" height="h-64"/></x-card>
    @endforeach
@endunless

@forelse($report['sections'] as $s)
    <section class="mb-6 break-inside-avoid-page">
        <h3 class="mb-1 flex items-center gap-2 text-base font-semibold text-slate-900">{{ $s['title'] }}@if($s['identifiable'])<x-badge tone="amber"><x-icon name="user-round" class="h-3 w-3"/> Student names</x-badge>@endif<span class="text-xs font-normal text-slate-400">{{ count($s['rows']) }} {{ count($s['rows']) == 1 ? 'row' : 'rows' }}</span></h3>
        @if($s['note'])<p class="mb-2 text-sm text-slate-500">{{ $s['note'] }}</p>@endif
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="tbl tbl-compact">
                <thead><tr>@foreach($s['columns'] as $i => $c)<th class="{{ in_array($i, $s['numeric']) ? 'text-right' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse($s['rows'] as $row)
                    <tr>@foreach($row as $i => $cell)<td class="{{ in_array($i, $s['numeric']) ? 'text-right tabular-nums' : '' }} {{ $i === 0 ? 'font-medium text-slate-800' : '' }}">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ max(1, count($s['columns'])) }}" class="py-6 text-center text-slate-400">Nothing to show for this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@empty
    <x-alert tone="info">This report has no sections you can see.</x-alert>
@endforelse
