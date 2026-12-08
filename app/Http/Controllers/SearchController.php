<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Visit;
use App\Services\AlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON endpoints behind the search box, the patient picker, the notification bell and the keep-alive ping. */
class SearchController extends Controller
{
    /** Global search box: patients the user may see. */
    public function global(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user->can('patients.view') || mb_strlen(trim((string) $request->query('q'))) < 2) {
            return response()->json(['results' => []]);
        }

        $patients = Patient::query()->with('schoolClass', 'arm')->search($request->query('q'))
            ->orderBy('last_name')->orderBy('first_name')->limit(7)->get();

        return response()->json(['results' => $patients->map(fn (Patient $p) => [
            'type' => 'patient',
            'title' => $p->full_name,
            'subtitle' => trim($p->class_label.' · '.$p->clinic_no.($p->admission_no ? ' · Adm '.$p->admission_no : '').($p->status !== 'active' ? ' · '.ucfirst($p->status) : '')),
            'url' => route('patients.show', $p),
            'initials' => $p->initials,
            'alert' => $p->has_alert && $user->hasPermission('patients.medical'),
        ])->values()]);
    }

    /** Patient picker used on sign-in, admission, prescriptions and so on. */
    public function patients(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $query = Patient::query()->with('schoolClass', 'arm', 'house', 'hostel')->search($q)->orderBy('last_name')->orderBy('first_name')->limit(10);
        if (! $request->boolean('all')) {
            $query->active();
        }
        $canMedical = $request->user()->hasAnyPermission('patients.medical', 'pharmacy.dispense');

        $openIds = Visit::query()->open()->whereIn('patient_id', $query->pluck('id'))->pluck('id', 'patient_id');

        return response()->json(['results' => $query->get()->map(fn (Patient $p) => [
            'id' => $p->id,
            'name' => $p->full_name,
            'initials' => $p->initials,
            'class' => $p->class_label,
            'clinic_no' => $p->clinic_no,
            'admission_no' => $p->admission_no,
            'gender' => $p->gender ? ucfirst($p->gender) : null,
            'age' => $p->age_label,
            'residence' => ucfirst($p->residence),
            'alert' => $canMedical && $p->has_alert,
            'weight' => $p->weight_kg,
            'status' => $p->status,
            'open_visit' => $openIds[$p->id] ?? null,
        ])->values()]);
    }

    public function alerts(Request $request, AlertService $service): JsonResponse
    {
        $alerts = $service->for($request->user());

        // the badge counts alert lines (things to look at), not the records behind them
        return response()->json(['alerts' => $alerts, 'total' => count($alerts)]);
    }

    /** Called by the browser while someone is actively working, so a long consultation never times out. */
    public function ping(): JsonResponse
    {
        return response()->json(['ok' => true]);
    }
}
