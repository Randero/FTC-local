@props([
    'label' => null, 'name', 'type' => 'text', 'value' => null, 'options' => null, 'placeholder' => null, 'hint' => null,
    'required' => false, 'rows' => 3, 'optionsPlaceholder' => null, 'text' => null, 'quickAdd' => null,
])
@php
    $dot = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $dot = trim(preg_replace('/\.+/', '.', $dot), '.');
    $current = old($dot, $value);
    $error = $errors->first($dot);
    $id = 'f_'.preg_replace('/[^a-z0-9]+/i', '_', $name).'_'.substr(md5($name.$attributes->get('id', '')), 0, 4);
    $isCheck = $type === 'checkbox';
    $canQuick = $quickAdd && $type === 'select' && auth()->user()?->can('lists.quickadd');
    $noun = ['classes' => 'class', 'arms' => 'arm', 'houses' => 'house', 'hostels' => 'hostel'][$quickAdd] ?? 'entry';
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'block']) }} @if($canQuick) x-data="quickAdd('{{ route('lists.quick-add', $quickAdd) }}')" @endif>
    @if($isCheck)
        <label for="{{ $id }}" class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 transition hover:bg-slate-50 has-[:checked]:border-brand-300 has-[:checked]:bg-brand-50">
            <input type="hidden" name="{{ $name }}" value="0">
            <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool) $current) {{ $attributes->except('class') }}
                   class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-200">
            <span class="text-sm"><span class="font-medium text-slate-800">{{ $label }}</span>@if($hint)<span class="mt-0.5 block text-xs text-slate-500">{{ $hint }}</span>@endif</span>
        </label>
    @else
        @if($label)
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if($required)<span class="ml-0.5 text-red-500">*</span>@endif</label>
                @if($canQuick)<button type="button" @click="open = !open; if (open) $nextTick(() => $refs.newName && $refs.newName.focus())" class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-xs font-semibold text-brand-600 hover:bg-brand-50" :aria-expanded="open"><x-icon name="plus" class="h-3.5 w-3.5"/> Add new</button>@endif
            </div>
        @endif

        @if($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}
                      class="input {{ $error ? '!border-red-400 !ring-4 !ring-red-100' : '' }}">{{ $current }}</textarea>
        @elseif($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" x-ref="sel" @required($required) {{ $attributes->except('class') }} class="input {{ $error ? '!border-red-400 !ring-4 !ring-red-100' : '' }}">
                @if($optionsPlaceholder !== null)<option value="">{{ $optionsPlaceholder }}</option>@endif
                @foreach(($options ?? []) as $optValue => $optLabel)
                    <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue && $current !== null && $current !== '')>{{ $optLabel }}</option>
                @endforeach
            </select>
            @if($canQuick)
                <div x-show="open" x-cloak x-transition class="mt-2 flex flex-wrap items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 p-2.5">
                    <input type="text" x-model="name" x-ref="newName" @keydown.enter.prevent="save($refs.sel)" maxlength="80" placeholder="New {{ $noun }} name" class="input !py-1.5 min-w-[8rem] flex-1">
                    @if($quickAdd === 'hostels')<select x-model="gender" class="input !w-28 !py-1.5"><option value="mixed">Mixed</option><option value="male">Boys</option><option value="female">Girls</option></select>@endif
                    <button type="button" @click="save($refs.sel)" :disabled="busy" class="rounded-lg bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">Add</button>
                    <button type="button" @click="open = false; error = ''" class="rounded-lg px-2 py-1.5 text-sm text-slate-500 hover:bg-white">Cancel</button>
                    <p x-show="error" x-text="error" class="w-full text-xs font-medium text-red-600"></p>
                </div>
            @endif
        @elseif($type === 'file')
            <input id="{{ $id }}" type="file" name="{{ $name }}" @required($required) {{ $attributes->except('class') }}
                   class="input !p-2 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-700">
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : $current }}" placeholder="{{ $placeholder }}" @required($required) {{ $attributes->except('class') }}
                   class="input {{ $error ? '!border-red-400 !ring-4 !ring-red-100' : '' }}">
        @endif

        @if($error)<p class="mt-1 flex items-center gap-1 text-xs font-medium text-red-600"><x-icon name="circle-alert" class="h-3.5 w-3.5"/> {{ $error }}</p>
        @elseif($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @endif
</div>
