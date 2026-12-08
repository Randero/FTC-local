{{-- Practice copy only: a small tab on the very bottom edge. It cannot be clicked, so it never gets in the way. --}}
@if(config('clinic.training'))
<div class="no-print pointer-events-none fixed bottom-0 left-1/2 z-[60] -translate-x-1/2 rounded-t-md bg-amber-400/90 px-2.5 py-px text-[0.6rem] font-bold uppercase tracking-[0.14em] text-amber-950" role="status">Training system · practice data</div>
@endif
