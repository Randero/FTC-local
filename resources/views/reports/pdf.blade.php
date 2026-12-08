<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $report['title'] }}</title>
<style>
    @page { margin: 18mm 14mm 16mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #0f172a; }
    .topbar { height: 6px; background: #12315e; }
    .goldbar { height: 2px; background: #b8893b; margin-top: 2px; }
    table.head { width: 100%; border-collapse: collapse; margin: 6px 0 0; }
    table.head td { vertical-align: middle; padding: 4px 0; }
    .head .crest { width: 78px; }
    .head .crest img { width: 58px; height: 58px; }
    .head .mid { text-align: center; padding: 0 8px; }
    .head h1 { margin: 0; font-family: 'DejaVu Serif', serif; font-size: 15px; color: #0b2447; text-transform: uppercase; letter-spacing: 1px; }
    .head .motto { margin: 2px 0; font-family: 'DejaVu Serif', serif; font-style: italic; font-size: 8.5px; color: #6b5420; }
    .head p { margin: 1px 0; color: #334155; font-size: 8.5px; }
    .head .qr { width: 78px; text-align: center; }
    .head .qr img { width: 66px; height: 66px; border: 1px solid #cbd5e1; padding: 2px; }
    .head .qr .l { font-size: 6px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #12315e; margin-top: 1px; }
    .head .qr .c { font-size: 6px; color: #475569; }
    .unitband { border-top: 1.5px solid #0b2447; border-bottom: 1.5px solid #0b2447; background: #f1f6fd; text-align: center; padding: 3px 0; margin-bottom: 10px; color: #12315e; font-weight: bold; letter-spacing: 3px; text-transform: uppercase; font-size: 8.5px; }
    h2 { font-size: 13px; text-align: center; margin: 6px 0 2px; text-transform: uppercase; letter-spacing: 1px; }
    .sub { text-align: center; color: #64748b; margin-bottom: 10px; }
    .stats { width: 100%; border-collapse: separate; border-spacing: 4px; margin-bottom: 8px; }
    .stats td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 5px 7px; border-radius: 3px; }
    .stats .l { font-size: 7.5px; text-transform: uppercase; color: #64748b; letter-spacing: .5px; }
    .stats .v { font-size: 12px; font-weight: bold; }
    h3 { font-size: 11px; margin: 12px 0 3px; }
    .note { color: #64748b; margin-bottom: 3px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.data th { background: #eef2f7; text-align: left; padding: 4px 5px; border: 1px solid #cbd5e1; font-size: 8.5px; text-transform: uppercase; }
    table.data td { padding: 3px 5px; border: 1px solid #e2e8f0; vertical-align: top; }
    table.data td.alt { background: #f8fafc; }
    .r { text-align: right; }
    .foot { position: fixed; bottom: -8mm; left: 0; right: 0; text-align: center; color: #64748b; font-size: 8px; border-top: 1px solid #cbd5e1; padding-top: 3px; }
</style>
</head>
<body>
<div class="topbar"></div><div class="goldbar"></div>
<table class="head"><tr>
    <td class="crest">@if($logo)<img src="{{ $logo }}" alt="">@endif</td>
    <td class="mid">
        <h1>{{ $school->name }}</h1>
        @if($school->motto)<div class="motto">“{{ $school->motto }}”</div>@endif
        <p>{{ $school->address }}</p>
        <p>{{ collect([$school->phone ? 'Tel: '.$school->phone : null, $school->email, $school->website])->filter()->implode('  •  ') }}</p>
    </td>
    <td class="qr">@if($qr)<img src="{{ $qr }}" alt="">
        <div class="l">Scan to verify</div><div class="c">{{ $verification->displayCode() }}</div>@endif</td>
</tr></table>
<div class="unitband">{{ $school->letterhead_note ?: 'School Health Clinic' }}</div>
<h2>{{ $report['title'] }}</h2>
<p class="sub">{{ $report['period'] }}@if($report['anonymised']) · anonymised summary @endif</p>

@if(! empty($report['stats']))
<table class="stats"><tr>
    @foreach($report['stats'] as $i => [$label, $value])
        <td><div class="l">{{ $label }}</div><div class="v">{{ $value }}</div></td>
        @if(($i + 1) % 5 === 0 && ! $loop->last)</tr><tr>@endif
    @endforeach
</tr></table>
@endif

@foreach($report['sections'] as $s)
    <h3>{{ $s['title'] }}</h3>
    @if($s['note'])<div class="note">{{ $s['note'] }}</div>@endif
    <table class="data">
        <thead><tr>@foreach($s['columns'] as $i => $c)<th class="{{ in_array($i, $s['numeric']) ? 'r' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($s['rows'] as $n => $row)
            <tr>@foreach($row as $i => $cell)<td class="{{ in_array($i, $s['numeric']) ? 'r' : '' }}{{ $n % 2 ? ' alt' : '' }}">{{ $cell }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ max(1, count($s['columns'])) }}" style="text-align:center;color:#94a3b8">Nothing to show for this period.</td></tr>
        @endforelse
        </tbody>
    </table>
@endforeach

<div class="foot">{{ \App\Support\Settings::get('print_footer') }}@if($verification) · Verification code {{ $verification->displayCode() }} (check at {{ \App\Support\Verification::baseLabel() }}/verify)@endif · Printed {{ now()->format('d M Y, H:i') }} by {{ $user->name }}</div>
</body>
</html>
