@php
    $tones = ['blue' => 'bg-brand-50 text-brand-600', 'teal' => 'bg-teal-50 text-teal-600', 'violet' => 'bg-violet-50 text-violet-600', 'rose' => 'bg-rose-50 text-rose-600', 'green' => 'bg-emerald-50 text-emerald-600'];
@endphp
<x-section title="Full history" icon="history" subtitle="Every visit, drug, admission, referral and immunisation in date order">
    @if($timeline->isEmpty())
        <x-empty icon="history" title="No history yet">The timeline fills in as the student uses the clinic.</x-empty>
    @else
        <ol class="relative ml-4 space-y-5 border-l border-slate-200 pl-8">
            @foreach($timeline as $e)
                <li class="relative">
                    <span class="absolute -left-[3.15rem] flex h-9 w-9 items-center justify-center rounded-full ring-4 ring-[var(--surface)] {{ $tones[$e['tone']] }}"><x-icon :name="$e['icon']" class="h-4 w-4"/></span>
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <p class="text-sm font-semibold text-slate-800">
                            @if($e['url'])<a href="{{ $e['url'] }}" class="hover:text-brand-600">{{ $e['title'] }}</a>@else{{ $e['title'] }}@endif
                        </p>
                        <time class="text-xs tabular-nums text-slate-400">{{ $e['at']->format('d M Y') }}{{ $e['type'] === 'visit' || $e['type'] === 'drug' ? ', '.$e['at']->format('H:i') : '' }}</time>
                    </div>
                    <p class="text-sm text-slate-500">{{ $e['detail'] }}</p>
                </li>
            @endforeach
        </ol>
    @endif
</x-section>
