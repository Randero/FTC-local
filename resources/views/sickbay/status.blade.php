@extends('layouts.app')
@section('title', 'Who is in sick bay')

@section('content')
<x-page-header title="Who is in the sick bay" :subtitle="$scope ? 'Students from '.$scope.' currently admitted.' : 'Students currently admitted. Status only: no clinical details are shown here.'"/>

<x-card :padded="false">
    @if($admissions->isEmpty())
        <x-empty icon="bed-double" title="Nobody is in the sick bay">When a student is admitted they will be listed here.</x-empty>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Student</th><th>Class</th><th>House</th><th>Ward / bed</th><th>Admitted</th><th>Stay</th></tr></thead>
            <tbody>
            @foreach($admissions as $a)
                <tr><td><x-patient-chip :patient="$a->patient" :link="false" :sub="$a->patient->gender ? ucfirst($a->patient->gender) : ''"/></td><td>{{ $a->patient->class_label }}</td><td>{{ $a->patient->house?->name ?? '–' }}</td>
                    <td>{{ $a->bed ? $a->bed->ward->name.' · '.$a->bed->label : '–' }}</td><td>{{ $a->admitted_at->format('D d M, H:i') }}</td>
                    <td><x-badge :tone="$a->isLongStay() ? 'amber' : 'slate'" dot>{{ $a->lengthLabel() }}</x-badge></td></tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-card>
@endsection
