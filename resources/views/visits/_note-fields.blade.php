{{-- SOAP fields. $model (optional) is the Alpine variable that holds values when amending a note. --}}
@php($m = $model ?? null)
@php($bind = fn ($f) => $m ? 'x-model='.'"'.$m.'.'.$f.'"' : '')
<div class="grid gap-4 md:grid-cols-2">
    <div class="md:col-span-1">
        <label class="mb-1.5 block text-sm font-medium text-slate-700">History of presenting complaint</label>
        <textarea name="history" rows="3" {!! $bind('history') !!} class="input" placeholder="Onset, duration, associated symptoms, what has been tried…">{{ $m ? '' : old('history') }}</textarea>
    </div>
    <div class="md:col-span-1">
        <label class="mb-1.5 block text-sm font-medium text-slate-700">Examination findings</label>
        <textarea name="examination" rows="3" {!! $bind('examination') !!} class="input" placeholder="General, chest, abdomen, throat, skin…">{{ $m ? '' : old('examination') }}</textarea>
    </div>
</div>
<div class="grid gap-4 md:grid-cols-2">
    @foreach(['subjective' => ['S', 'Subjective', 'What the student reports'], 'objective' => ['O', 'Objective', 'Measurements and findings'], 'assessment' => ['A', 'Assessment', 'Working diagnosis'], 'plan' => ['P', 'Plan', 'Treatment, advice, follow-up']] as $f => [$letter, $title, $hint])
        <div>
            <label class="mb-1.5 flex items-center gap-2 text-sm font-medium text-slate-700"><span class="flex h-5 w-5 items-center justify-center rounded-md bg-brand-600 text-[0.7rem] font-bold text-white">{{ $letter }}</span>{{ $title }} <span class="text-xs font-normal text-slate-400">{{ $hint }}</span></label>
            <textarea name="{{ $f }}" rows="3" {!! $bind($f) !!} class="input">{{ $m ? '' : old($f) }}</textarea>
        </div>
    @endforeach
</div>
