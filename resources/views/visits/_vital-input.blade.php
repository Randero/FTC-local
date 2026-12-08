@php($has = isset($ranges[$param]))
<div>
    <label class="mb-1 flex items-baseline justify-between text-xs font-semibold text-slate-600">
        <span>{{ $label }}</span><span class="font-normal text-slate-400">{{ $unit }}</span>
    </label>
    <input type="number" name="{{ $param }}" step="{{ $step ?? 1 }}" inputmode="decimal" value="{{ old($param) }}" x-model="v.{{ $param }}" @isset($min) min="{{ $min }}" @endisset @isset($max) max="{{ $max }}" @endisset
           class="input tabular-nums" :class="flag('{{ $param }}') ? '!border-red-400 !ring-4 !ring-red-100' : ''" placeholder="–">
    @if($has)
        <p class="mt-1 min-h-[1rem] text-[0.7rem]" :class="flag('{{ $param }}') ? 'font-semibold text-red-600' : 'text-slate-400'">
            <span x-show="flag('{{ $param }}')" x-text="flag('{{ $param }}') === 'high' ? 'High · ' : 'Low · '"></span><span x-text="hint('{{ $param }}')"></span>
        </p>
    @else
        <p class="mt-1 min-h-[1rem]"></p>
    @endif
</div>
