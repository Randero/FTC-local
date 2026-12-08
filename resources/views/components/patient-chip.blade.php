@props(['patient', 'link' => true, 'sub' => null])
{{-- Avatar + name + class line. Shows a small alert marker when the student has a medical alert. --}}
@php($tag = $link && auth()->user()->can('patients.view') ? 'a' : 'div')
<{{ $tag }} @if($tag === 'a') href="{{ route('patients.show', $patient) }}" @endif {{ $attributes->merge(['class' => 'group flex min-w-0 items-center gap-3']) }}>
    <x-avatar :patient="$patient"/>
    <span class="min-w-0 leading-tight">
        <span class="flex items-center gap-1.5">
            <span class="truncate text-sm font-semibold text-slate-800 {{ $tag === 'a' ? 'group-hover:text-brand-600' : '' }}">{{ $patient->full_name }}</span>
            @if($patient->has_alert && auth()->user()->hasAnyPermission('patients.medical', 'pharmacy.dispense'))
                <span title="Medical alert" class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-red-600 text-white"><x-icon name="triangle-alert" class="h-2.5 w-2.5"/></span>
            @endif
        </span>
        <span class="block truncate text-xs text-slate-500">{{ $sub ?? ($patient->class_label.' · '.$patient->clinic_no) }}</span>
    </span>
</{{ $tag }}>
