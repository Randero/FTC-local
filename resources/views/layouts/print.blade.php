@php($school = \App\Models\School::current())
<!doctype html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Print') · {{ $school->short_name ?: $school->name }}</title>
    <script src="{{ asset('theme-init.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { margin: 12mm 12mm 20mm; @bottom-right { content: "Page " counter(page) " of " counter(pages); font-size: 8.5px; color: #64748b; } }
        @media print { body { font-size: 12px; } }
    </style>
</head>
<body class="min-h-screen bg-page py-6 print:bg-white print:py-0">
<div class="no-print mx-auto mb-4 flex max-w-[210mm] items-center justify-between gap-3 px-4">
    <a href="{{ $back ?? url()->previous() }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-600"><x-icon name="arrow-left" class="h-4 w-4"/> Back</a>
    <div class="flex items-center gap-2">
        <x-theme-toggle/>
        <x-btn type="button" icon="printer" onclick="window.print()">Print</x-btn>
    </div>
</div>

{{-- The sheet is always black on white, whichever theme is on screen --}}
<article class="paper relative mx-auto max-w-[210mm] rounded-xl p-[14mm] shadow-card print:max-w-none print:rounded-none print:p-0" style="background:#fff;color:#0f172a">
    {{-- the section content runs first, so a print view can describe its document before the letterhead asks for the QR code --}}
    @php($content = trim($__env->yieldContent('content')))
    @php($verification = \App\Support\Verification::issue(trim($__env->yieldContent('title'))))
    <div class="wm" aria-hidden="true">@if($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="">@else<x-brand-mark class="h-full w-full"/>@endif</div>
    @include('partials.letterhead', ['school' => $school, 'verification' => $verification])
    {!! $content !!}
    <footer class="doc-foot">
        <span class="min-w-0">{{ \App\Support\Settings::get('print_footer') ?: 'Confidential: contains protected health information.' }}@if($verification)<br><b>Verification code {{ $verification->displayCode() }}</b> · check at {{ \App\Support\Verification::baseLabel() }}/verify @endif</span>
        <span class="shrink-0 text-right">Printed {{ now()->format('d M Y, H:i') }} by {{ auth()->user()->name }}</span>
    </footer>
    @php(\App\Support\Verification::reset())
</article>
</body>
</html>
