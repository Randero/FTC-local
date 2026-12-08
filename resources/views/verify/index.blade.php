@extends('layouts.guest')
@section('title', 'Verify a document')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-10 sm:py-16">
    <div class="mx-auto max-w-md text-center">
        <x-brand-mark large class="mx-auto h-16 w-16 !rounded-2xl"/>
        <h1 class="font-serif mt-4 text-balance text-xl font-semibold uppercase tracking-[0.06em] text-slate-900">{{ $school?->name ?? \App\Support\Brand::name() }}</h1>
        <p class="mt-1 text-[0.68rem] font-semibold uppercase tracking-[0.28em] text-brand-600">Document verification</p>
        <p class="mt-6 text-sm leading-relaxed text-slate-600">Every official clinic document carries a QR code and a verification code. Scan the QR code with a phone camera, or type the code printed beneath it.</p>
        <form method="POST" action="{{ route('verify.lookup') }}" class="mt-6 rounded-2xl bg-white p-5 text-left shadow-card" style="background:#fff;color:#0f172a">
            @csrf
            <label class="block text-sm font-semibold text-slate-700" for="code">Verification code</label>
            <div class="mt-2 flex gap-2">
                <input id="code" name="code" value="{{ old('code') }}" placeholder="XXXX-XXXX-XXXX" autocomplete="off" autofocus class="input flex-1 font-mono uppercase tracking-wider" style="background:#fff;color:#0f172a">
                <button type="submit" class="rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700">Check</button>
            </div>
            @error('code')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </form>
    </div>
</div>
@endsection
