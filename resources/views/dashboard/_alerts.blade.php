@php
    $tint = ['danger' => 'bg-red-50 text-red-600', 'warning' => 'bg-amber-50 text-amber-600', 'info' => 'bg-brand-50 text-brand-600'];
@endphp
<x-card>
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Needs attention</h3>
            <p class="text-sm text-slate-500">Alerts for stock, follow-ups and long stays</p>
        </div>
        @if(count($alerts))<span class="flex h-6 min-w-6 items-center justify-center rounded-full bg-red-600 px-1.5 text-xs font-bold text-white">{{ count($alerts) }}</span>@endif
    </div>
    @if(! count($alerts))
        <div class="flex flex-col items-center gap-2 py-8 text-center text-sm text-slate-500"><x-icon name="circle-check" class="h-9 w-9 text-emerald-500"/>All clear. Nothing needs attention.</div>
    @else
        <ul class="space-y-1">
            @foreach($alerts as $a)
                <li>
                    <a href="{{ $a['url'] }}" class="flex items-center gap-3 rounded-xl px-1 py-2 transition hover:bg-slate-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $tint[$a['level']] }}"><x-icon :name="$a['icon']" class="h-[1.1rem] w-[1.1rem]"/></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-800">{{ $a['title'] }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $a['detail'] }}</span>
                        </span>
                        <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-slate-300"/>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
