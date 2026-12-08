@extends('layouts.app')
@section('title', 'School and clinic settings')

@section('content')
@php($tabs = ['school' => ['School profile', 'school'], 'clinic' => ['Clinic setup and thresholds', 'sliders-horizontal'], 'ranges' => ['Vital-sign ranges', 'activity'], 'wards' => ['Sick bay wards and beds', 'bed-double']])
<x-page-header title="School and clinic settings" subtitle="The school profile appears on every printout. Thresholds drive alerts, flags and security rules."/>

<div x-data="{ tab: '{{ array_key_exists($tab, $tabs) ? $tab : 'school' }}' }">
    <div class="mb-5 flex gap-1 overflow-x-auto rounded-2xl bg-white p-1.5 shadow-card scroll-thin">
        @foreach($tabs as $k => [$label, $icon])
            <button type="button" @click="tab = '{{ $k }}'" class="flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium transition" :class="tab === '{{ $k }}' ? 'bg-brand-600 text-white shadow-brand' : 'text-slate-600 hover:bg-slate-100'"><x-icon :name="$icon" class="h-4 w-4"/> {{ $label }}</button>
        @endforeach
    </div>

    {{-- ---------------------------------------------------------------- school --}}
    <div x-show="tab === 'school'">
        <form method="POST" action="{{ route('settings.school') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
            @csrf @method('PUT')
            <x-section title="School profile" icon="school">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field class="sm:col-span-2" label="School name" name="name" :value="$school->name" required/>
                    <x-field label="Short name" name="short_name" :value="$school->short_name" hint="Shown in the browser tab and sidebar"/>
                    <x-field label="Motto" name="motto" :value="$school->motto"/>
                    <x-field class="sm:col-span-2" label="Address" name="address" :value="$school->address"/>
                    <x-field label="Phone" name="phone" :value="$school->phone"/><x-field label="Email" name="email" type="email" :value="$school->email"/>
                    <x-field label="Website" name="website" :value="$school->website"/><x-field label="Principal" name="principal_name" :value="$school->principal_name"/>
                    <x-field class="sm:col-span-2" label="Letterhead line for the clinic" name="letterhead_note" :value="$school->letterhead_note" placeholder="School Health Clinic"/>
                </div>
            </x-section>
            <div class="space-y-6">
                <x-section title="Letterhead logo" icon="image">
                    <p class="mb-3 text-sm text-slate-500">The school's own logo. Printed at the top of every report, letter, slip and card.</p>
                    <div class="mb-4 flex h-32 items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50">@if($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="" class="max-h-28 object-contain">@else<span class="text-sm text-slate-400">No letterhead logo yet</span>@endif</div>
                    <x-field label="Upload the letterhead logo" name="logo" type="file" accept="image/*" hint="PNG or JPG, up to 2 MB. A square image works best."/>
                    @if($school->logoUrl())<div class="mt-3"><x-field type="checkbox" label="Remove the letterhead logo" name="remove_logo"/></div>@endif
                </x-section>
                <x-section title="System name and logo" icon="badge-check">
                    <p class="mb-3 text-sm text-slate-500">Shown on the sign-in page, the top of the menu and the browser tab.</p>
                    <x-field label="System name" name="system_name" :value="\App\Support\Brand::name()" required hint="For example School Clinic, FTC Health Centre, Sick Bay"/>
                    <div class="my-4 flex h-32 items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-slate-50"><x-brand-mark class="h-24 w-24 !rounded-2xl"/></div>
                    <x-field label="Upload the system logo" name="system_logo" type="file" accept="image/*" hint="PNG or JPG, up to 2 MB. Leave empty to keep the built-in clinic icon."/>
                    @if(\App\Support\Brand::logoUrl())<div class="mt-3"><x-field type="checkbox" label="Go back to the built-in clinic icon" name="remove_system_logo"/></div>@endif
                </x-section>
                <x-section title="Verification QR code" icon="qr-code">
                    <p class="mb-3 text-sm text-slate-500">Every printed report, letter and slip carries a QR code that opens a public page confirming the document is genuine. Phones must be able to reach this address.</p>
                    <x-field label="Address opened by the QR code" name="verify_base_url" :value="\App\Support\Settings::get('verify_base_url', '')" placeholder="{{ config('app.url') }}" hint="Leave empty to use {{ config('app.url') }}. On a school network use the clinic PC's address, for example http://192.168.1.20:8000"/>
                    <a href="{{ route('verifications.index') }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600 hover:underline"><x-icon name="qr-code" class="h-4 w-4"/> See issued documents</a>
                </x-section>
                <x-btn type="submit" icon="save" class="w-full !py-3">Save school profile</x-btn>
            </div>
        </form>
    </div>

    {{-- ---------------------------------------------------------------- clinic --}}
    <div x-show="tab === 'clinic'" x-cloak>
        <form method="POST" action="{{ route('settings.clinic') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="grid gap-6 xl:grid-cols-2">
                <x-section title="Working hours" icon="clock"><div class="grid gap-4 sm:grid-cols-2"><x-field label="Opens" name="clinic_hours_start" type="time" :value="$s['clinic_hours_start']" required/><x-field label="Closes" name="clinic_hours_end" type="time" :value="$s['clinic_hours_end']" required/><x-field class="sm:col-span-2" label="Note" name="clinic_hours_note" :value="$s['clinic_hours_note']"/></div></x-section>
                <x-section title="Alerts and flags" icon="bell-ring"><div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Frequent visitor after (visits per term)" name="frequent_visit_threshold" type="number" :value="$s['frequent_visit_threshold']" required/>
                    <x-field label="Long sick bay stay alert (hours)" name="sickbay_alert_hours" type="number" :value="$s['sickbay_alert_hours']" required/>
                    <x-field label="Expiry alerts (days before)" name="expiry_alert_days" :value="$s['expiry_alert_days']" required hint="e.g. 90,60,30"/>
                    <x-field label="Follow-up grace (days)" name="followup_grace_days" type="number" :value="$s['followup_grace_days']" required hint="Days late before a follow-up is flagged"/></div></x-section>
                <x-section title="Security" icon="shield-check"><div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Sign out after inactivity (minutes)" name="idle_timeout_minutes" type="number" :value="$s['idle_timeout_minutes']" required/>
                    <x-field label="Lock after failed sign-ins" name="max_login_attempts" type="number" :value="$s['max_login_attempts']" required/>
                    <x-field label="Lock-out length (minutes)" name="lockout_minutes" type="number" :value="$s['lockout_minutes']" required/>
                    <x-field label="Minimum password length" name="password_min_length" type="number" :value="$s['password_min_length']" required/></div></x-section>
                <x-section title="Backups and records" icon="database-backup"><div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Daily backup time" name="backup_time" type="time" :value="$s['backup_time']" required/>
                    <x-field label="Keep daily backups (count)" name="backup_keep_daily" type="number" :value="$s['backup_keep_daily']" required/>
                    <x-field label="Keep monthly backups (months)" name="backup_keep_monthly" type="number" :value="$s['backup_keep_monthly']" required/>
                    <x-field label="Retention of archived records (years)" name="retention_years" type="number" :value="$s['retention_years']" required/>
                    <x-field label="Clinic number prefix" name="prefix_clinic_no" :value="$s['prefix_clinic_no']" required hint="Applies to new patients only"/>
                    <x-field class="sm:col-span-2" label="Printed footer" name="print_footer" :value="$s['print_footer']"/></div></x-section>
            </div>
            <div class="flex justify-end"><x-btn type="submit" icon="save">Save clinic settings</x-btn></div>
        </form>
    </div>

    {{-- ---------------------------------------------------------------- ranges --}}
    <div x-show="tab === 'ranges'" x-cloak>
        <form method="POST" action="{{ route('settings.ranges') }}">
            @csrf @method('PUT')
            <x-card :padded="false">
                <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-semibold text-slate-900">Normal ranges by age group</h3><p class="text-sm text-slate-500">A reading outside its range is flagged in red during triage and in the sick bay. Leave a box empty for "no limit".</p></div>
                <div class="overflow-x-auto"><table class="tbl">
                    <thead><tr><th>Measurement</th><th>Age group (years)</th><th class="w-32">Lowest normal</th><th class="w-32">Highest normal</th></tr></thead>
                    <tbody>
                    @foreach($params as $p => [$label, $unit])
                        @foreach($ranges->get($p, collect()) as $r)
                            <tr><td class="font-medium text-slate-800">@if($loop->first){{ $label }} <span class="text-xs text-slate-400">{{ $unit }}</span>@endif</td><td>{{ rtrim(rtrim(number_format($r->age_min, 1), '0'), '.') }} – {{ rtrim(rtrim(number_format($r->age_max, 1), '0'), '.') }}</td>
                                <td><input type="number" step="0.1" name="ranges[{{ $r->id }}][min]" value="{{ $r->min_value }}" class="input !py-1.5 tabular-nums"></td><td><input type="number" step="0.1" name="ranges[{{ $r->id }}][max]" value="{{ $r->max_value }}" class="input !py-1.5 tabular-nums"></td></tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table></div>
                <div class="flex justify-end border-t border-slate-100 p-5"><x-btn type="submit" icon="save">Save ranges</x-btn></div>
            </x-card>
        </form>
    </div>

    {{-- ---------------------------------------------------------------- wards --}}
    <div x-show="tab === 'wards'" x-cloak class="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-4">
            @forelse($wards as $w)
                <x-card>
                    <div class="mb-3 flex items-center justify-between"><div><h3 class="font-semibold text-slate-900">{{ $w->name }} @unless($w->is_active)<x-badge>Closed</x-badge>@endunless</h3><p class="text-xs text-slate-500">{{ \App\Support\Lists::wardGenders()[$w->gender] }} ward · {{ $w->beds->where('is_active', true)->count() }} beds</p></div>
                        @if($w->is_active)<form method="POST" action="{{ route('settings.wards.destroy', $w) }}" data-confirm="Close this ward and its beds? Past admissions are kept." data-confirm-label="Close ward">@csrf @method('DELETE')<x-btn type="submit" size="xs" variant="ghost" class="text-red-600">Close ward</x-btn></form>@endif</div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($w->beds->where('is_active', true) as $b)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-xs font-bold text-slate-700">{{ $b->label }}
                                <form method="POST" action="{{ route('settings.beds.destroy', $b) }}" data-confirm="Remove bed {{ $b->label }}?" data-confirm-label="Remove">@csrf @method('DELETE')<button class="text-slate-400 hover:text-red-600" aria-label="Remove bed"><x-icon name="x" class="h-3 w-3"/></button></form></span>
                        @endforeach
                        @if($w->is_active)<form method="POST" action="{{ route('settings.beds.store', $w) }}" class="flex items-center gap-1">@csrf<input name="label" required maxlength="20" placeholder="New bed" class="input !w-24 !py-1 !text-xs"><button class="rounded-lg bg-brand-50 p-1.5 text-brand-600 hover:bg-brand-100" aria-label="Add bed"><x-icon name="plus" class="h-3.5 w-3.5"/></button></form>@endif
                    </div>
                </x-card>
            @empty
                <x-card><x-empty icon="bed-double" title="No wards yet"/></x-card>
            @endforelse
        </div>
        <x-section title="Add a ward" icon="plus">
            <form method="POST" action="{{ route('settings.wards.store') }}" class="space-y-4">@csrf
                <x-field label="Ward name" name="name" required placeholder="Male ward"/><x-field label="For" name="gender" type="select" :options="\App\Support\Lists::wardGenders()" required/>
                <div class="grid grid-cols-2 gap-4"><x-field label="Number of beds" name="beds" type="number" min="0" max="40" value="6"/><x-field label="Bed label prefix" name="prefix" placeholder="M" maxlength="4"/></div>
                <x-btn type="submit" icon="plus" class="w-full">Add ward</x-btn>
            </form>
        </x-section>
    </div>
</div>
@endsection
