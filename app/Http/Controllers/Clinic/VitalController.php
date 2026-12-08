<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Models\Vital;
use App\Services\VitalsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VitalController extends Controller
{
    public function store(Request $request, Visit $visit): RedirectResponse
    {
        $this->guardRestricted($visit);
        $data = $request->validate([
            'temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'systolic' => ['nullable', 'integer', 'between:40,260'],
            'diastolic' => ['nullable', 'integer', 'between:20,160', 'required_with:systolic'],
            'pulse' => ['nullable', 'integer', 'between:20,260'],
            'resp_rate' => ['nullable', 'integer', 'between:4,80'],
            'spo2' => ['nullable', 'integer', 'between:50,100'],
            'weight_kg' => ['nullable', 'numeric', 'between:3,300'],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'glucose_mgdl' => ['nullable', 'numeric', 'between:10,800'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $values = array_filter($data, fn ($v) => $v !== null && $v !== '');
        unset($values['notes']);
        if (! $values) {
            return back()->withErrors(['temperature_c' => 'Enter at least one measurement.'])->withInput();
        }

        $patient = $visit->patient;
        $flags = VitalsService::evaluate($patient->age, $values);

        $vital = Vital::create($data + [
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'recorded_at' => now(),
            'flags' => $flags ?: null,
            'recorded_by' => $request->user()->id,
        ]);

        // keep the student's latest measurements current
        $update = array_filter(['weight_kg' => $vital->weight_kg, 'height_cm' => $vital->height_cm]);
        if ($update) {
            $patient->update($update);
        }

        if ($visit->status === 'waiting' || $visit->status === 'in_triage') {
            $visit->update(['status' => 'with_clinician', 'called_at' => $visit->called_at ?? now(), 'attended_by' => $visit->attended_by ?? $request->user()->id]);
        }

        $redirect = redirect()->route('visits.show', $visit)->withFragment('triage');
        if ($flags) {
            $critical = VitalsService::isCritical($values);

            return $redirect->with($critical ? 'error' : 'warning', ($critical ? 'Critical reading. ' : 'Outside the normal range for age: ').collect($flags)->pluck('message')->take(3)->implode(' '));
        }

        return $redirect->with('success', 'Vital signs recorded. All within the normal range.');
    }
}
