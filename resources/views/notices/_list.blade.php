@if($notices->isEmpty())
    <x-empty icon="bell-off" title="No notices">No student from your list has been seen at the clinic in this period.</x-empty>
@else
    <div class="divide-y divide-slate-100">
        @foreach($notices as $v)
            @php
                $slip = $v->excuseSlips->first(fn ($s) => $s->to_date->gte(today()));
                $tone = ['returned_to_class' => 'green', 'rest_in_hostel' => 'blue', 'admitted' => 'violet', 'sent_home' => 'amber', 'referred' => 'red'][$v->outcome] ?? 'slate';
                $icon = ['returned_to_class' => 'school', 'rest_in_hostel' => 'house', 'admitted' => 'bed-double', 'sent_home' => 'door-open', 'referred' => 'ambulance'][$v->outcome] ?? 'bell';
            @endphp
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-4">
                <x-patient-chip :patient="$v->patient" :link="false" class="min-w-[14rem] flex-1"/>
                <div class="text-sm text-slate-600"><x-icon name="clock" class="mr-1 inline h-4 w-4 text-slate-400"/>Seen {{ $v->arrived_at->format('D d M, H:i') }}</div>
                <x-badge :tone="$tone"><x-icon :name="$icon" class="h-3 w-3"/> {{ $v->outcome_label }}</x-badge>
                @if($slip)<x-badge tone="amber"><x-icon name="file-text" class="h-3 w-3"/> Excused: {{ \App\Support\Lists::excuseTypes()[$slip->type] }} until {{ $slip->to_date->format('d M') }}</x-badge>@endif
            </div>
        @endforeach
    </div>
@endif
