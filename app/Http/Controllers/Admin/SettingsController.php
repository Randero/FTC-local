<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\NormalRange;
use App\Models\School;
use App\Models\Ward;
use App\Services\VitalsService;
use App\Support\Lists;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.settings.index', [
            'school' => School::current(),
            'tab' => $request->query('tab', 'school'),
            's' => Settings::all(),
            'ranges' => NormalRange::query()->orderBy('parameter')->orderBy('age_min')->get()->groupBy('parameter'),
            'params' => Lists::vitalParameters(),
            'wards' => Ward::query()->with('beds')->orderBy('name')->get(),
        ]);
    }

    public function school(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'], 'short_name' => ['nullable', 'string', 'max:30'], 'motto' => ['nullable', 'string', 'max:200'],
            'address' => ['nullable', 'string', 'max:500'], 'phone' => ['nullable', 'string', 'max:60'], 'email' => ['nullable', 'email', 'max:150'], 'website' => ['nullable', 'string', 'max:150'],
            'principal_name' => ['nullable', 'string', 'max:150'], 'letterhead_note' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048'],
            'system_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048'],
            'system_name' => ['required', 'string', 'max:40'],
            'verify_base_url' => ['nullable', 'url', 'max:150'],
        ]);
        $school = School::current();
        $disk = Storage::disk('public');

        // letterhead logo
        if ($request->hasFile('logo') || $request->boolean('remove_logo')) {
            if ($school->logo_path) {
                $disk->delete($school->logo_path);
            }
            $data['logo_path'] = $request->hasFile('logo') ? $request->file('logo')->store('school', 'public') : null;
        }

        // system logo (sign-in page, menu) and name
        $oldSystemLogo = (string) Settings::get('system_logo_path', '');
        if ($request->hasFile('system_logo') || $request->boolean('remove_system_logo')) {
            if ($oldSystemLogo !== '') {
                $disk->delete($oldSystemLogo);
            }
            Settings::set('system_logo_path', $request->hasFile('system_logo') ? $request->file('system_logo')->store('school', 'public') : '');
        }
        Settings::set('system_name', trim($data['system_name']));
        Settings::set('verify_base_url', rtrim(trim((string) ($data['verify_base_url'] ?? '')), '/'));

        unset($data['logo'], $data['system_logo'], $data['system_name'], $data['verify_base_url']);
        $school->update($data);

        return redirect()->route('settings.index', ['tab' => 'school'])->with('success', 'Saved. The letterhead logo and school details now appear on every printout, and the system name and logo on the sign-in page and menu.');
    }

    public function clinic(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'clinic_hours_start' => ['required', 'date_format:H:i'], 'clinic_hours_end' => ['required', 'date_format:H:i'], 'clinic_hours_note' => ['nullable', 'string', 'max:255'],
            'frequent_visit_threshold' => ['required', 'integer', 'between:2,50'], 'sickbay_alert_hours' => ['required', 'integer', 'between:1,240'],
            'expiry_alert_days' => ['required', 'regex:/^\d{1,3}(\s*,\s*\d{1,3}){0,4}$/'], 'followup_grace_days' => ['required', 'integer', 'between:0,30'],
            'retention_years' => ['required', 'integer', 'between:1,50'],
            'idle_timeout_minutes' => ['required', 'integer', 'between:2,120'], 'max_login_attempts' => ['required', 'integer', 'between:3,20'], 'lockout_minutes' => ['required', 'integer', 'between:1,240'], 'password_min_length' => ['required', 'integer', 'between:8,32'],
            'backup_keep_daily' => ['required', 'integer', 'between:1,365'], 'backup_keep_monthly' => ['required', 'integer', 'between:1,60'], 'backup_time' => ['required', 'date_format:H:i'],
            'prefix_clinic_no' => ['required', 'string', 'max:10', 'alpha_num'],
            'print_footer' => ['nullable', 'string', 'max:300'],
        ]);
        foreach ($data as $key => $value) {
            Settings::set($key, $value ?? '');
        }

        return redirect()->route('settings.index', ['tab' => 'clinic'])->with('success', 'Clinic settings saved.');
    }

    public function ranges(Request $request): RedirectResponse
    {
        $data = $request->validate(['ranges' => ['required', 'array'], 'ranges.*.min' => ['nullable', 'numeric'], 'ranges.*.max' => ['nullable', 'numeric']]);
        foreach ($data['ranges'] as $id => $r) {
            NormalRange::query()->whereKey($id)->update(['min_value' => $r['min'] ?? null, 'max_value' => $r['max'] ?? null]);
        }
        VitalsService::flush();

        return redirect()->route('settings.index', ['tab' => 'ranges'])->with('success', 'Normal ranges updated. New readings are checked against them straight away.');
    }

    public function storeWard(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'gender' => ['required', Rule::in(array_keys(Lists::wardGenders()))], 'beds' => ['nullable', 'integer', 'between:0,40'], 'prefix' => ['nullable', 'string', 'max:4']]);
        $ward = Ward::create(['name' => $data['name'], 'gender' => $data['gender']]);
        $prefix = $data['prefix'] ?: strtoupper(substr($data['name'], 0, 1));
        foreach (range(1, (int) ($data['beds'] ?? 0)) as $n) {
            if ($n > 0) {
                Bed::create(['ward_id' => $ward->id, 'label' => "$prefix-$n"]);
            }
        }

        return redirect()->route('settings.index', ['tab' => 'wards'])->with('success', 'Ward added.');
    }

    public function destroyWard(Ward $ward): RedirectResponse
    {
        if (\App\Models\SickbayAdmission::query()->whereIn('bed_id', $ward->beds->pluck('id'))->where('status', 'admitted')->exists()) {
            return back()->with('error', 'Students are admitted in this ward. Discharge them first.');
        }
        $ward->update(['is_active' => false]);
        $ward->beds()->update(['is_active' => false]);

        return redirect()->route('settings.index', ['tab' => 'wards'])->with('success', 'Ward closed. Past admissions are kept.');
    }

    public function storeBed(Request $request, Ward $ward): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:20']]);
        $ward->beds()->create($data);

        return redirect()->route('settings.index', ['tab' => 'wards'])->with('success', 'Bed added.');
    }

    public function destroyBed(Bed $bed): RedirectResponse
    {
        if ($bed->currentAdmission) {
            return back()->with('error', 'A student is in this bed.');
        }
        $bed->update(['is_active' => false]);

        return redirect()->route('settings.index', ['tab' => 'wards'])->with('success', 'Bed removed from use.');
    }
}
