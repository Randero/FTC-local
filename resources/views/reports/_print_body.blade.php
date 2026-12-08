{{-- Report body for paper: key figures, then one clean table per section --}}
@if(! empty($report['stats']))
    <div class="rp-stats">
        @foreach($report['stats'] as [$label, $value])
            <div class="rp-stat"><p>{{ $label }}</p><p>{{ $value }}</p></div>
        @endforeach
    </div>
@endif

@forelse($report['sections'] as $s)
    <section class="rp-sec">
        <h3><span>{{ $s['title'] }}@if($s['identifiable']) <small>· lists student names</small>@endif</span><small>{{ count($s['rows']) }} {{ count($s['rows']) == 1 ? 'row' : 'rows' }}</small></h3>
        @if($s['note'])<p class="rp-note">{{ $s['note'] }}</p>@endif
        <table class="rp-table">
            <thead><tr>@foreach($s['columns'] as $i => $c)<th class="{{ in_array($i, $s['numeric']) ? 'num' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($s['rows'] as $row)
                <tr>@foreach($row as $i => $cell)<td class="{{ in_array($i, $s['numeric']) ? 'num' : '' }} {{ $i === 0 && mb_strlen((string) $cell) < 24 ? 'nw' : '' }}">{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ max(1, count($s['columns'])) }}" class="rp-empty">Nothing to show for this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@empty
    <p class="rp-empty">This report has no sections you can see.</p>
@endforelse

<div class="doc-sign">
    <div>Prepared by: {{ auth()->user()->name }}, {{ auth()->user()->role?->name }}</div>
    <div>Reviewed by (school nurse / principal): name, signature and date</div>
</div>
