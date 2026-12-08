@extends('layouts.guest')
@section('title', 'Verify a document')

@section('content')
<div class="min-h-screen bg-slate-50 px-4 py-10 sm:py-16">
    <div class="mx-auto max-w-xl">
        <div class="mb-6 flex flex-col items-center text-center">
            <x-brand-mark large class="h-16 w-16 !rounded-2xl"/>
            <h1 class="font-serif mt-4 text-balance text-xl font-semibold uppercase tracking-[0.06em] text-slate-900">{{ $school?->name ?? \App\Support\Brand::name() }}</h1>
            <p class="mt-1 text-[0.68rem] font-semibold uppercase tracking-[0.28em] text-brand-600">Document verification</p>
        </div>

        @if(! $record)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-6 text-center shadow-card" style="background:#fef2f2;color:#7f1d1d">
                <x-icon name="circle-x" class="mx-auto h-12 w-12 text-red-500"/>
                <h2 class="font-display mt-3 text-xl font-bold">No matching document</h2>
                <p class="mt-2 text-sm leading-relaxed">We could not find a document with the code <b class="font-mono">{{ $typed ?: 'entered' }}</b>. Check the code printed under the QR code and try again. If it still does not match, the paper may not be genuine. Please contact the school clinic.</p>
            </div>
        @elseif($record->isRevoked())
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-6 text-center shadow-card" style="background:#fffbeb;color:#78350f">
                <x-icon name="triangle-alert" class="mx-auto h-12 w-12 text-amber-500"/>
                <h2 class="font-display mt-3 text-xl font-bold">This document has been withdrawn</h2>
                <p class="mt-2 text-sm leading-relaxed">The clinic withdrew it on {{ $record->revoked_at->format('d F Y') }}@if($record->revoked_reason): {{ $record->revoked_reason }}@endif. Do not rely on it. Please ask the school clinic for the current version.</p>
            </div>
        @else
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 text-center shadow-card" style="background:#ecfdf5;color:#064e3b">
                <x-icon name="shield-check" class="mx-auto h-12 w-12 text-emerald-500"/>
                <h2 class="font-display mt-3 text-xl font-bold">Genuine document</h2>
                <p class="mt-2 text-sm leading-relaxed">This document was issued by the school clinic. Please check that the details below match the paper you are holding.</p>
            </div>
        @endif

        @if($record)
            <dl class="mt-5 divide-y divide-slate-200 overflow-hidden rounded-2xl bg-white text-sm shadow-card" style="background:#fff;color:#0f172a">
                @foreach([
                    ['Document', $record->doc_type], ['Title', $record->title], ['Reference', $record->doc_ref], ['Concerning', $record->subject], ['Details', $record->summary],
                    ['Issued on', $record->issued_at->format('d F Y, H:i')], ['Issued by', collect([$record->issued_by_name, $record->issued_by_role])->filter()->implode(', ')],
                    ['Verification code', $record->displayCode()],
                ] as [$label, $value])
                    @if(filled($value))
                        <div class="grid grid-cols-[8.5rem_1fr] gap-3 px-5 py-3"><dt class="font-semibold text-slate-500">{{ $label }}</dt><dd class="min-w-0 break-words font-medium {{ $label === 'Verification code' ? 'font-mono tracking-wider' : '' }}">{{ $value }}</dd></div>
                    @endif
                @endforeach
            </dl>
            <p class="mt-3 text-center text-xs text-slate-500">This page confirms who issued the document and when. For privacy it shows no medical details and only the student's initials.</p>
        @endif

        <form method="POST" action="{{ route('verify.lookup') }}" class="mt-8 rounded-2xl bg-white p-5 shadow-card" style="background:#fff;color:#0f172a">
            @csrf
            <label class="block text-sm font-semibold text-slate-700" for="code">Check another document</label>
            <div class="mt-2 flex gap-2">
                <input id="code" name="code" value="{{ old('code') }}" placeholder="XXXX-XXXX-XXXX" autocomplete="off" class="input flex-1 font-mono uppercase tracking-wider" style="background:#fff;color:#0f172a">
                <button type="submit" class="rounded-xl bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700">Check</button>
            </div>
            @error('code')<p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </form>
    </div>
</div>
@endsection
