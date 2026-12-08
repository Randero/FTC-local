@props(['large' => false])
{{-- The system logo uploaded in School and clinic settings, or the built-in mark: blue rounded square, white medical cross, heartbeat line --}}
@if($systemLogo = \App\Support\Brand::logoUrl())
<img src="{{ $systemLogo }}" alt="{{ \App\Support\Brand::name() }}" {{ $attributes->merge(['class' => 'h-10 w-10 object-contain']) }}>
@else
<svg {{ $attributes->merge(['class' => 'h-10 w-10']) }} viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="School Clinic">
    <defs>
        <linearGradient id="bm-g{{ $large ? 'l' : 's' }}" x1="0" y1="0" x2="64" y2="64" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="#3b8ae6"/>
            <stop offset="1" stop-color="#16498f"/>
        </linearGradient>
    </defs>
    <rect width="64" height="64" rx="16" fill="url(#bm-g{{ $large ? 'l' : 's' }})"/>
    <path d="M26 14h12a2 2 0 0 1 2 2v10h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H40v10a2 2 0 0 1-2 2H26a2 2 0 0 1-2-2V38H14a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h10V16a2 2 0 0 1 2-2Z" fill="#fff" opacity=".97"/>
    <path d="M14 33h9l3-6 5 12 4-9 2.5 3H50" fill="none" stroke="#1f65bd" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@endif
