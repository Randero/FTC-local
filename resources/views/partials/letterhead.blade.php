{{-- School letterhead used on every printout: crest, school name, motto, address, contact details and the verification QR code --}}
@php($qr = ($verification ?? null) ? \App\Support\Verification::qrDataUri($verification, 220) : null)
<header class="lh">
    <div class="lh-bar"></div>
    <div class="lh-gold"></div>
    <div class="lh-row">
        <div class="lh-crest">
            @if($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="">@else<x-brand-mark class="h-full w-full"/>@endif
        </div>
        <div class="lh-id">
            <h1>{{ $school->name }}</h1>
            @if($school->motto)<p class="lh-motto">“{{ $school->motto }}”</p>@endif
            <p class="lh-orn" aria-hidden="true"><span></span><i></i><span></span></p>
            @if($school->address)<p class="lh-addr">{{ $school->address }}</p>@endif
            @if($school->phone || $school->email || $school->website)
                <p class="lh-contact">@if($school->phone)<span>Tel: {{ $school->phone }}</span>@endif @if($school->email)<span>{{ $school->email }}</span>@endif @if($school->website)<span>{{ $school->website }}</span>@endif</p>
            @endif
        </div>
        <div class="lh-qr">
            @if($qr)
                <img src="{{ $qr }}" alt="Verification QR code">
                <p>Scan to verify</p>
                <b>{{ $verification->displayCode() }}</b>
            @endif
        </div>
    </div>
    <div class="lh-unit"><span>{{ $school->letterhead_note ?: 'School Health Clinic' }}</span></div>
</header>
