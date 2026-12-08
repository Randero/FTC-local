<?php

namespace App\Services;

use App\Models\Bed;
use App\Models\ClinicalNote;
use App\Models\Dispensing;
use App\Models\Hostel;
use App\Models\Immunisation;
use App\Models\LabRequest;
use App\Models\LabRequestItem;
use App\Models\Incident;
use App\Models\Item;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\SchoolClass;
use App\Models\SickbayAdmission;
use App\Models\StockBatch;
use App\Models\Term;
use App\Models\User;
use App\Models\Vaccine;
use App\Models\Visit;
use App\Models\VisitDiagnosis;
use App\Support\Lists;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds every report as plain data: stats, optional chart specs and sections (title, columns, rows).
 * The same data feeds the web page, the print view, the PDF and the Excel export, so they can never disagree.
 * Sections flagged `identifiable` show student names and are hidden from users who only hold summary access.
 * Restricted visits (counselling, reproductive health) are never included.
 */
class ReportService
{
    /** @return array<string,array{title:string,description:string,icon:string,identifiable:bool,group:string}> */
    public function catalog(): array
    {
        return [
            'daily-register' => ['title' => 'Daily clinic register', 'description' => 'Every student seen, with complaint, diagnosis, treatment and outcome.', 'icon' => 'clipboard-list', 'identifiable' => true, 'group' => 'Clinic'],
            'term-health' => ['title' => 'Termly / annual health report', 'description' => 'Total visits, top illnesses, admissions, referrals and trends.', 'icon' => 'file-bar-chart', 'identifiable' => false, 'group' => 'Clinic'],
            'morbidity' => ['title' => 'Morbidity report', 'description' => 'Cases per diagnosis by week or month, class, gender and hostel.', 'icon' => 'activity', 'identifiable' => false, 'group' => 'Clinic'],
            'frequent-visitors' => ['title' => 'Frequent visitors', 'description' => 'Students above a set number of visits in the period.', 'icon' => 'repeat', 'identifiable' => true, 'group' => 'Clinic'],
            'sickbay' => ['title' => 'Sick bay report', 'description' => 'Admissions, length of stay and bed occupancy.', 'icon' => 'bed-double', 'identifiable' => false, 'group' => 'Wards and referrals'],
            'referrals' => ['title' => 'Referral report', 'description' => 'Referrals by hospital, reason and outcome.', 'icon' => 'ambulance', 'identifiable' => false, 'group' => 'Wards and referrals'],
            'incidents' => ['title' => 'Injury and incident report', 'description' => 'Injuries by location, activity and severity.', 'icon' => 'triangle-alert', 'identifiable' => false, 'group' => 'Wards and referrals'],
            'laboratory' => ['title' => 'Laboratory report', 'description' => 'Tests done, abnormal and positive results per test, and the lab register.', 'icon' => 'flask-conical', 'identifiable' => false, 'group' => 'Wards and referrals'],
            'drug-consumption' => ['title' => 'Drug consumption', 'description' => 'Quantity and cost used per drug, per term and per diagnosis.', 'icon' => 'pill', 'identifiable' => false, 'group' => 'Pharmacy'],
            'stock-expiry' => ['title' => 'Stock and expiry', 'description' => 'Balances, items below reorder level, expired and soon-to-expire stock.', 'icon' => 'package-search', 'identifiable' => false, 'group' => 'Pharmacy'],
            'immunisation-coverage' => ['title' => 'Immunisation coverage', 'description' => 'Percentage covered per vaccine, per class.', 'icon' => 'syringe', 'identifiable' => false, 'group' => 'Prevention'],
            'staff-activity' => ['title' => 'Staff activity', 'description' => 'Visits handled and drugs dispensed per staff member.', 'icon' => 'users-round', 'identifiable' => false, 'group' => 'Administration'],
        ];
    }

    public function available(User $user): array
    {
        $detailed = $user->hasPermission('reports.detailed');

        return collect($this->catalog())->filter(fn ($r) => $detailed || ! $r['identifiable'] || false)->all();
    }

    /** Clean filter values with sensible defaults (the current term to date). */
    public function filters(array $input): array
    {
        $term = Term::current();
        $from = ! empty($input['from']) ? Carbon::parse($input['from']) : ($term?->starts_on ?? today()->subDays(30));
        $to = ! empty($input['to']) ? Carbon::parse($input['to']) : today();

        if (! empty($input['term'])) {
            $t = Term::query()->find($input['term']);
            if ($t) {
                [$from, $to] = [$t->starts_on, min($t->ends_on, today()->endOfDay())];
            }
        }

        return [
            'from' => $from->copy()->startOfDay(), 'to' => $to->copy()->endOfDay(),
            'term' => $input['term'] ?? null, 'class' => $input['class'] ?? null, 'gender' => $input['gender'] ?? null, 'hostel' => $input['hostel'] ?? null,
            'period' => in_array($input['period'] ?? '', ['week', 'month'], true) ? $input['period'] : 'month',
            'threshold' => (int) ($input['threshold'] ?? Settings::get('frequent_visit_threshold', 5)),
        ];
    }

    public function run(string $key, array $f, User $user): array
    {
        abort_unless(isset($this->catalog()[$key]), 404);
        $meta = $this->catalog()[$key];
        $detailed = $user->hasPermission('reports.detailed');
        abort_if($meta['identifiable'] && ! $detailed, 403, 'This report shows student names. Your role has summary access only.');

        $report = match ($key) {
            'daily-register' => $this->dailyRegister($f),
            'term-health' => $this->termHealth($f),
            'morbidity' => $this->morbidity($f),
            'frequent-visitors' => $this->frequentVisitors($f),
            'sickbay' => $this->sickbay($f),
            'referrals' => $this->referrals($f),
            'incidents' => $this->incidents($f),
            'laboratory' => $this->laboratory($f),
            'drug-consumption' => $this->drugConsumption($f),
            'stock-expiry' => $this->stockExpiry(),
            'immunisation-coverage' => $this->immunisationCoverage(),
            'staff-activity' => $this->staffActivity($f),
        };

        // anonymised summaries: drop every section that shows names
        if (! $detailed) {
            $report['sections'] = array_values(array_filter($report['sections'], fn ($s) => empty($s['identifiable'])));
            $report['anonymised'] = true;
        }

        return $report + ['key' => $key, 'title' => $meta['title'], 'anonymised' => false, 'period' => $f['from']->format('d M Y').' to '.$f['to']->format('d M Y')];
    }

    // ------------------------------------------------------------------ helpers
    protected function visits(array $f): Builder
    {
        return Visit::query()->whereNull('restricted_category')->where('status', '!=', 'cancelled')
            ->whereBetween('arrived_at', [$f['from'], $f['to']])
            ->when($f['class'] || $f['gender'] || $f['hostel'], fn ($q) => $q->whereHas('patient', fn ($p) => $p
                ->when($f['class'], fn ($x) => $x->where('school_class_id', $f['class']))
                ->when($f['gender'], fn ($x) => $x->where('gender', $f['gender']))
                ->when($f['hostel'], fn ($x) => $x->where('hostel_id', $f['hostel']))));
    }

    protected function patientFilter(Builder $q, array $f, string $relation = 'patient'): Builder
    {
        return $q->when($f['class'] || $f['gender'] || $f['hostel'], fn ($x) => $x->whereHas($relation, fn ($p) => $p
            ->when($f['class'], fn ($y) => $y->where('school_class_id', $f['class']))
            ->when($f['gender'], fn ($y) => $y->where('gender', $f['gender']))
            ->when($f['hostel'], fn ($y) => $y->where('hostel_id', $f['hostel']))));
    }

    protected function n($v, int $dec = 0): string
    {
        return number_format((float) $v, $dec);
    }

    protected function section(string $title, array $columns, $rows, bool $identifiable = false, ?string $note = null, array $numeric = []): array
    {
        return ['title' => $title, 'columns' => $columns, 'rows' => collect($rows)->map(fn ($r) => array_values($r))->values()->all(), 'identifiable' => $identifiable, 'note' => $note, 'numeric' => $numeric];
    }

    protected function pct($part, $whole): string
    {
        return $whole ? round($part / $whole * 100, 1).'%' : '–';
    }

    // ============================================================ 1 daily register
    protected function dailyRegister(array $f): array
    {
        $visits = $this->visits($f)->with('patient.schoolClass', 'patient.arm', 'visitDiagnoses.diagnosis', 'prescriptions.items.item', 'treatments', 'attendedBy')->orderBy('arrived_at')->get();

        $rows = $visits->map(fn (Visit $v) => [
            $v->arrived_at->format('d M H:i'), $v->patient->full_name, $v->patient->class_label, $v->complaint,
            $v->visitDiagnoses->map(fn ($d) => $d->diagnosis->name)->implode('; ') ?: '–',
            collect([$v->treatments->pluck('description')->implode('; '), $v->prescriptions->flatMap->items->map(fn ($i) => $i->item->display_name)->unique()->implode(', ')])->filter()->implode(' | ') ?: '–',
            $v->outcome_label ?? Lists::visitStatuses()[$v->status], $v->attendedBy?->name ?? '–',
        ]);

        return [
            'stats' => [
                ['Visits', $visits->count()], ['Different students', $visits->pluck('patient_id')->unique()->count()],
                ['Returned to class', $visits->where('outcome', 'returned_to_class')->count()], ['Sent home', $visits->where('outcome', 'sent_home')->count()],
                ['Admitted', $visits->where('outcome', 'admitted')->count()], ['Referred', $visits->where('outcome', 'referred')->count()],
            ],
            'sections' => [$this->section('Clinic register', ['Time', 'Student', 'Class', 'Complaint', 'Diagnosis', 'Treatment', 'Outcome', 'Seen by'], $rows, true)],
        ];
    }

    // =========================================================== 2 term health
    protected function termHealth(array $f): array
    {
        $visits = $this->visits($f)->with('patient.schoolClass')->get();
        $students = Patient::query()->active()->where('type', 'student')->count();
        $clinicDays = $visits->map(fn ($v) => $v->arrived_at->format('Y-m-d'))->unique()->count();

        $dx = VisitDiagnosis::query()->join('visits', 'visits.id', '=', 'visit_diagnoses.visit_id')->join('diagnoses', 'diagnoses.id', '=', 'visit_diagnoses.diagnosis_id')
            ->where('visits.school_id', auth()->user()->school_id)->whereNull('visits.deleted_at')->whereNull('visits.restricted_category')->whereBetween('visits.arrived_at', [$f['from'], $f['to']])
            ->select('diagnoses.name', 'diagnoses.code', DB::raw('count(*) as c'))->groupBy('diagnoses.name', 'diagnoses.code')->orderByDesc('c')->limit(10)->get();
        $totalDx = max(1, $dx->sum('c'));

        $complaints = $visits->groupBy('complaint')->map->count()->sortDesc()->take(10);
        $monthly = $visits->groupBy(fn ($v) => $v->arrived_at->format('Y-m'))->sortKeys()->map->count();
        $admissions = SickbayAdmission::query()->whereBetween('admitted_at', [$f['from'], $f['to']])->get();
        $referrals = Referral::query()->whereBetween('referred_at', [$f['from'], $f['to']])->count();

        return [
            'stats' => [
                ['Total visits', $visits->count()], ['Different students', $visits->pluck('patient_id')->unique()->count()],
                ['Share of students who visited', $this->pct($visits->pluck('patient_id')->unique()->count(), $students)], ['Average visits per clinic day', $clinicDays ? round($visits->count() / $clinicDays, 1) : '–'],
                ['Sick bay admissions', $admissions->count()], ['Hospital referrals', $referrals], ['Sent home', $visits->where('outcome', 'sent_home')->count()],
            ],
            'charts' => [['title' => 'Visits per month', 'spec' => ['type' => 'bar', 'labels' => $monthly->keys()->map(fn ($m) => Carbon::parse($m.'-01')->format('M Y'))->all(), 'datasets' => [['label' => 'Visits', 'data' => $monthly->values()->all(), 'color' => 'blue']]]]],
            'sections' => [
                $this->section('Top 10 diagnoses', ['Rank', 'Diagnosis', 'ICD-10', 'Cases', 'Share'], $dx->values()->map(fn ($d, $i) => [$i + 1, $d->name, $d->code ?? '–', $d->c, $this->pct($d->c, $totalDx)]), false, null, [3, 4]),
                $this->section('Top 10 complaints', ['Rank', 'Complaint', 'Visits'], $complaints->keys()->values()->map(fn ($c, $i) => [$i + 1, $c, $complaints[$c]]), false, null, [2]),
                $this->section('Outcomes', ['Outcome', 'Visits', 'Share'], collect(Lists::outcomes())->map(fn ($l, $k) => [$l, $visits->where('outcome', $k)->count(), $this->pct($visits->where('outcome', $k)->count(), $visits->count())])->values(), false, null, [1, 2]),
                $this->section('Visits by class', ['Class', 'Visits', 'Different students'], $visits->groupBy(fn ($v) => $v->patient->schoolClass?->name ?? 'Staff / none')->map(fn ($g, $name) => [$name, $g->count(), $g->pluck('patient_id')->unique()->count()])->sortKeys()->values(), false, null, [1, 2]),
                $this->section('Visits by month', ['Month', 'Visits'], $monthly->map(fn ($c, $m) => [Carbon::parse($m.'-01')->format('F Y'), $c])->values(), false, null, [1]),
            ],
        ];
    }

    // ============================================================= 3 morbidity
    protected function morbidity(array $f): array
    {
        $rows = VisitDiagnosis::query()->join('visits', 'visits.id', '=', 'visit_diagnoses.visit_id')->join('diagnoses', 'diagnoses.id', '=', 'visit_diagnoses.diagnosis_id')
            ->join('patients', 'patients.id', '=', 'visits.patient_id')->leftJoin('school_classes', 'school_classes.id', '=', 'patients.school_class_id')->leftJoin('hostels', 'hostels.id', '=', 'patients.hostel_id')
            ->where('visits.school_id', auth()->user()->school_id)->whereNull('visits.deleted_at')->whereNull('visits.restricted_category')->whereBetween('visits.arrived_at', [$f['from'], $f['to']])
            ->when($f['class'], fn ($q) => $q->where('patients.school_class_id', $f['class']))->when($f['gender'], fn ($q) => $q->where('patients.gender', $f['gender']))->when($f['hostel'], fn ($q) => $q->where('patients.hostel_id', $f['hostel']))
            ->get(['diagnoses.name as dx', 'visits.arrived_at', 'patients.gender', 'school_classes.name as class', 'hostels.name as hostel']);

        $week = $f['period'] === 'week';
        $key = fn ($r) => $week ? Carbon::parse($r->arrived_at)->startOfWeek()->format('Y-m-d') : Carbon::parse($r->arrived_at)->format('Y-m');
        $label = fn ($k) => $week ? 'Wk '.Carbon::parse($k)->format('d M') : Carbon::parse($k.'-01')->format('M Y');
        $periods = $rows->map($key)->unique()->sort()->values();
        $top = $rows->groupBy('dx')->map->count()->sortDesc()->take(15);

        $pivot = $top->keys()->map(function ($dx) use ($rows, $periods, $key, $top) {
            $g = $rows->where('dx', $dx)->groupBy($key);

            return array_merge([$dx], $periods->map(fn ($p) => $g->get($p)?->count() ?? 0)->all(), [$top[$dx]]);
        });
        $group = fn ($field, $blank) => $rows->groupBy(fn ($r) => $r->{$field} ?: $blank)->map(fn ($g, $name) => [$name, $g->count(), $g->groupBy('dx')->map->count()->sortDesc()->keys()->first() ?? '–'])->sortByDesc(fn ($r) => $r[1])->values();

        return [
            'stats' => [['Diagnoses recorded', $rows->count()], ['Different diagnoses', $rows->pluck('dx')->unique()->count()], ['Most common', $top->keys()->first() ?? '–']],
            'sections' => [
                $this->section('Top 15 diagnoses by '.($week ? 'week' : 'month'), array_merge(['Diagnosis'], $periods->map($label)->all(), ['Total']), $pivot, false, null, range(1, $periods->count() + 1)),
                $this->section('Cases by class', ['Class', 'Cases', 'Most common diagnosis'], $group('class', 'Staff / none'), false, null, [1]),
                $this->section('Cases by gender', ['Gender', 'Cases', 'Most common diagnosis'], $group('gender', 'Not recorded')->map(fn ($r) => [ucfirst($r[0]), $r[1], $r[2]]), false, null, [1]),
                $this->section('Cases by hostel', ['Hostel', 'Cases', 'Most common diagnosis'], $group('hostel', 'Day students'), false, null, [1]),
            ],
        ];
    }

    // ======================================================= 4 frequent visitors
    protected function frequentVisitors(array $f): array
    {
        $t = max(2, $f['threshold']);
        $groups = $this->visits($f)->with('patient.schoolClass', 'patient.arm')->get()->groupBy('patient_id')->filter(fn ($g) => $g->count() >= $t)->sortByDesc(fn ($g) => $g->count());

        $rows = $groups->map(fn (Collection $g) => [
            $g->first()->patient->full_name, $g->first()->patient->class_label, $g->count(),
            $g->groupBy('complaint')->map->count()->sortDesc()->keys()->first(), $g->sortByDesc('arrived_at')->first()->arrived_at->format('d M Y'),
            $g->count() >= $t * 2 ? 'Review: possible undiagnosed problem or welfare concern' : 'Monitor',
        ])->values();

        return [
            'stats' => [['Students at or above the threshold', $rows->count()], ['Threshold (visits)', $t], ['Highest number of visits', $groups->map->count()->max() ?? 0]],
            'sections' => [$this->section('Frequent visitors ('.$t.' or more visits)', ['Student', 'Class', 'Visits', 'Most common complaint', 'Last visit', 'Suggested action'], $rows, true, 'Repeated visits can mean an undiagnosed illness, bullying, or avoidance of class. Review each case.', [2])],
        ];
    }

    // ================================================================ 5 sick bay
    protected function sickbay(array $f): array
    {
        $adm = $this->patientFilter(SickbayAdmission::query()->with('patient.schoolClass', 'patient.arm', 'bed.ward')->where(fn ($q) => $q->whereBetween('admitted_at', [$f['from'], $f['to']])), $f)->orderBy('admitted_at')->get();
        $hours = $adm->map->hoursAdmitted();
        $beds = Bed::query()->where('is_active', true)->count();
        $periodHours = max(1, $f['from']->diffInHours($f['to']));
        $bedHours = $adm->sum(fn ($a) => max(0, $a->admitted_at->max($f['from'])->diffInMinutes(($a->discharged_at ?? now())->min($f['to'])) / 60));

        return [
            'stats' => [
                ['Admissions', $adm->count()], ['Average stay', $hours->isNotEmpty() ? round($hours->avg(), 1).' hrs' : '–'], ['Longest stay', $hours->isNotEmpty() ? round($hours->max(), 1).' hrs' : '–'],
                ['Beds', $beds], ['Bed occupancy', $beds ? round($bedHours / ($beds * $periodHours) * 100, 1).'%' : '–'], ['Stays over '.Settings::get('sickbay_alert_hours', 24).' hrs', $adm->filter(fn ($a) => $a->hoursAdmitted() >= Settings::get('sickbay_alert_hours', 24))->count()],
            ],
            'sections' => [
                $this->section('Outcome of admissions', ['Outcome', 'Admissions', 'Average stay (hrs)'], collect(Lists::dischargeOutcomes())->map(fn ($l, $k) => [$l, $adm->where('discharge_outcome', $k)->count(), $adm->where('discharge_outcome', $k)->isNotEmpty() ? round($adm->where('discharge_outcome', $k)->avg(fn ($a) => $a->hoursAdmitted()), 1) : '–'])->push(['Still admitted', $adm->where('status', 'admitted')->count(), '–'])->values(), false, null, [1, 2]),
                $this->section('By ward', ['Ward', 'Admissions', 'Average stay (hrs)'], $adm->groupBy(fn ($a) => $a->bed?->ward?->name ?? 'No bed')->map(fn ($g, $w) => [$w, $g->count(), round($g->avg(fn ($a) => $a->hoursAdmitted()), 1)])->values(), false, null, [1, 2]),
                $this->section('Admissions', ['Admission', 'Student', 'Class', 'Admitted', 'Discharged', 'Stay (hrs)', 'Bed', 'Reason', 'Outcome'], $adm->map(fn ($a) => [$a->admission_no, $a->patient->full_name, $a->patient->class_label, $a->admitted_at->format('d M H:i'), $a->discharged_at?->format('d M H:i') ?? 'Still admitted', $a->hoursAdmitted(), $a->bed ? $a->bed->ward->name.' '.$a->bed->label : '–', $a->reason, Lists::dischargeOutcomes()[$a->discharge_outcome] ?? '–']), true),
            ],
        ];
    }

    // =============================================================== 6 referrals
    protected function referrals(array $f): array
    {
        $refs = $this->patientFilter(Referral::query()->with('patient.schoolClass', 'patient.arm', 'hospital')->whereBetween('referred_at', [$f['from'], $f['to']]), $f)->orderBy('referred_at')->get();

        return [
            'stats' => [['Referrals', $refs->count()], ['Emergency', $refs->where('urgency', 'emergency')->count()], ['Urgent', $refs->where('urgency', 'urgent')->count()], ['Still awaiting result', $refs->whereIn('status', ['pending', 'attended', 'admitted'])->count()], ['Parent told', $this->pct($refs->where('parent_notified', true)->count(), $refs->count())]],
            'sections' => [
                $this->section('By hospital', ['Hospital', 'Referrals', 'Admitted', 'Back at school'], $refs->groupBy(fn ($r) => $r->hospital->name)->map(fn ($g, $h) => [$h, $g->count(), $g->whereNotNull('admitted_on')->count(), $g->whereNotNull('returned_on')->count()])->sortByDesc(fn ($r) => $r[1])->values(), false, null, [1, 2, 3]),
                $this->section('By reason', ['Reason', 'Referrals'], $refs->groupBy(fn ($r) => \Illuminate\Support\Str::limit($r->reason, 60))->map(fn ($g, $reason) => [$reason, $g->count()])->sortByDesc(fn ($r) => $r[1])->take(15)->values(), false, null, [1]),
                $this->section('By outcome', ['Status', 'Referrals'], collect(Lists::referralStatuses())->map(fn ($l, $k) => [$l, $refs->where('status', $k)->count()])->values(), false, null, [1]),
                $this->section('Referrals', ['Referral', 'Date', 'Student', 'Class', 'Hospital', 'Urgency', 'Reason', 'Hospital diagnosis', 'Status'], $refs->map(fn ($r) => [$r->referral_no, $r->referred_at->format('d M Y'), $r->patient->full_name, $r->patient->class_label, $r->hospital->name, ucfirst($r->urgency), $r->reason, $r->hospital_diagnosis ?? '–', Lists::referralStatuses()[$r->status]]), true),
            ],
        ];
    }

    // =============================================================== 7 incidents
    protected function incidents(array $f): array
    {
        $inc = $this->patientFilter(Incident::query()->with('patient.schoolClass', 'patient.arm')->whereBetween('occurred_at', [$f['from'], $f['to']]), $f)->orderBy('occurred_at')->get();
        $by = fn ($field, $blank = 'Not recorded') => $inc->groupBy(fn ($i) => $i->{$field} ?: $blank)->map(fn ($g, $k) => [$k, $g->count(), $g->where('severity', 'serious')->count()])->sortByDesc(fn ($r) => $r[1])->values();

        return [
            'stats' => [['Incidents', $inc->count()], ['Serious', $inc->where('severity', 'serious')->count()], ['Moderate', $inc->where('severity', 'moderate')->count()], ['Minor', $inc->where('severity', 'minor')->count()]],
            'sections' => [
                $this->section('By location', ['Location', 'Incidents', 'Serious'], $by('location'), false, null, [1, 2]),
                $this->section('By activity', ['Activity', 'Incidents', 'Serious'], $by('activity'), false, null, [1, 2]),
                $this->section('By type', ['Type', 'Incidents', 'Serious'], $inc->groupBy('type')->map(fn ($g, $t) => [Lists::incidentTypes()[$t] ?? $t, $g->count(), $g->where('severity', 'serious')->count()])->values(), false, null, [1, 2]),
                $this->section('Incident list', ['Report', 'When', 'Student', 'Class', 'Type', 'Location', 'Severity', 'Action taken'], $inc->map(fn ($i) => [$i->incident_no, $i->occurred_at->format('d M Y H:i'), $i->patient?->full_name ?? '–', $i->patient?->class_label ?? '–', Lists::incidentTypes()[$i->type], $i->location, ucfirst($i->severity), $i->action_taken ?? '–']), true),
            ],
        ];
    }

    // ============================================================ laboratory
    protected function laboratory(array $f): array
    {
        $items = LabRequestItem::query()->with('test', 'request.patient.schoolClass', 'request.patient.arm')
            ->whereNotNull('resulted_at')->whereBetween('resulted_at', [$f['from'], $f['to']])
            ->whereHas('request', fn ($r) => $this->patientFilter($r, $f))->orderBy('resulted_at')->get();
        $requests = $this->patientFilter(LabRequest::query()->whereBetween('requested_at', [$f['from'], $f['to']]), $f)->get(['id', 'status']);

        $abnormal = fn ($g) => $g->filter(fn ($i) => $i->isAbnormal())->count();
        $byTest = $items->groupBy('lab_test_id')->map(fn ($g) => [$g->first()->test->name, $g->first()->test->category, $g->count(), $abnormal($g), $this->pct($abnormal($g), $g->count())])->sortByDesc(fn ($r) => $r[2])->values();
        $byCategory = $items->groupBy(fn ($i) => $i->test->category)->map(fn ($g, $c) => [$c, $g->count(), $abnormal($g)])->sortByDesc(fn ($r) => $r[1])->values();

        return [
            'stats' => [['Requests', $requests->count()], ['Completed', $requests->where('status', 'completed')->count()], ['Still waiting', $requests->whereIn('status', ['requested', 'collected'])->count()], ['Results entered', $items->count()], ['Abnormal results', $abnormal($items)]],
            'sections' => [
                $this->section('Tests performed', ['Test', 'Category', 'Done', 'Abnormal', 'Abnormal %'], $byTest, false, 'Abnormal means outside the normal range, or a positive / not-normal answer.', [2, 3, 4]),
                $this->section('By category', ['Category', 'Results', 'Abnormal'], $byCategory, false, null, [1, 2]),
                $this->section('Laboratory register', ['Date', 'Student', 'Class', 'Test', 'Result', 'Flag'], $items->map(fn ($i) => [
                    $i->resulted_at->format('d M Y H:i'), $i->request->patient->full_name, $i->request->patient->class_label, $i->test->name,
                    trim($i->result_value.' '.$i->test->unit), $i->flag ? ucfirst($i->flag) : '–',
                ]), true),
            ],
        ];
    }

    // ========================================================= 8 drug consumption
    protected function drugConsumption(array $f): array
    {
        $disp = Dispensing::query()->join('items', 'items.id', '=', 'dispensings.item_id')->join('stock_batches', 'stock_batches.id', '=', 'dispensings.batch_id')
            ->where('dispensings.school_id', auth()->user()->school_id)->whereBetween('dispensings.dispensed_at', [$f['from'], $f['to']])
            ->get(['items.generic_name', 'items.strength', 'items.form', 'items.unit', 'items.category', 'dispensings.quantity', 'dispensings.dispensed_at', 'dispensings.visit_id', 'stock_batches.unit_cost']);

        $byDrug = $disp->groupBy(fn ($d) => trim($d->generic_name.' '.$d->strength.' '.$d->form))->map(fn ($g, $name) => [$name, $g->first()->category ?? '–', $g->sum('quantity').' '.$g->first()->unit, $g->count(), $g->sum(fn ($d) => $d->quantity * $d->unit_cost)])->sortByDesc(fn ($r) => $r[4])->values();

        $terms = Term::query()->with('session')->orderBy('starts_on')->get();
        $byTerm = $terms->map(function (Term $t) use ($disp) {
            $in = $disp->filter(fn ($d) => Carbon::parse($d->dispensed_at)->between($t->starts_on->copy()->startOfDay(), $t->ends_on->copy()->endOfDay()));

            return [$t->label, $in->count(), $in->sum(fn ($d) => $d->quantity * $d->unit_cost)];
        })->filter(fn ($r) => $r[1] > 0)->values();

        $dxCost = VisitDiagnosis::query()->join('dispensings', 'dispensings.visit_id', '=', 'visit_diagnoses.visit_id')->join('diagnoses', 'diagnoses.id', '=', 'visit_diagnoses.diagnosis_id')->join('stock_batches', 'stock_batches.id', '=', 'dispensings.batch_id')
            ->where('dispensings.school_id', auth()->user()->school_id)->whereBetween('dispensings.dispensed_at', [$f['from'], $f['to']])->where('visit_diagnoses.type', 'primary')
            ->select('diagnoses.name', DB::raw('count(distinct dispensings.visit_id) as visits'), DB::raw('sum(dispensings.quantity * stock_batches.unit_cost) as cost'))->groupBy('diagnoses.name')->orderByDesc('cost')->limit(15)->get();

        $total = $disp->sum(fn ($d) => $d->quantity * $d->unit_cost);

        return [
            'stats' => [['Total drug cost', '₦'.$this->n($total)], ['Different items used', $byDrug->count()], ['Dispensing lines', $disp->count()]],
            'charts' => [['title' => 'Top 8 items by cost (₦)', 'spec' => ['type' => 'bar', 'horizontal' => true, 'labels' => $byDrug->take(8)->pluck(0)->all(), 'datasets' => [['label' => 'Cost', 'data' => $byDrug->take(8)->pluck(4)->map(fn ($v) => round($v))->all(), 'color' => 'teal']]]]],
            'sections' => [
                $this->section('Consumption per item', ['Item', 'Category', 'Quantity used', 'Times dispensed', 'Cost (₦)'], $byDrug->map(fn ($r) => [$r[0], $r[1], $r[2], $r[3], $this->n($r[4])]), false, null, [3, 4]),
                $this->section('Consumption per term', ['Term', 'Times dispensed', 'Cost (₦)'], $byTerm->map(fn ($r) => [$r[0], $r[1], $this->n($r[2])]), false, null, [1, 2]),
                $this->section('Cost per primary diagnosis', ['Diagnosis', 'Visits with drugs', 'Cost (₦)'], $dxCost->map(fn ($r) => [$r->name, $r->visits, $this->n($r->cost)]), false, null, [1, 2]),
            ],
        ];
    }

    // ========================================================== 9 stock and expiry
    protected function stockExpiry(): array
    {
        $items = Item::query()->active()->withBalances()->orderBy('type')->orderBy('generic_name')->get();
        $low = $items->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level);
        $batches = StockBatch::query()->with('item')->where('quantity_remaining', '>', 0)->get();
        $expired = $batches->filter->isExpired();
        $soon = $batches->filter(fn ($b) => ! $b->isExpired() && $b->expires_on && $b->expires_on->lte(today()->addDays(90)))->sortBy('expires_on');
        $value = $batches->sum(fn ($b) => $b->quantity_remaining * $b->unit_cost);
        $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');

        return [
            'stats' => [['Catalogue items', $items->count()], ['Stock value', '₦'.$this->n($value)], ['Below reorder level', $low->count()], ['Out of stock', $items->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= 0)->count()], ['Expired batches', $expired->count()], ['Expiring in 90 days', $soon->count()]],
            'sections' => [
                $this->section('Items below reorder level', ['Item', 'Type', 'Usable stock', 'Reorder level', 'Shortfall'], $low->map(fn ($i) => [$i->display_name, ucfirst($i->type), $q($i->usableQty()).' '.$i->unit, $q($i->reorder_level), $q(max(0, $i->reorder_level - $i->usableQty()))])->values(), false, null, [2, 3, 4]),
                $this->section('Expired stock still on the shelf', ['Item', 'Batch', 'Expired on', 'Quantity', 'Value (₦)'], $expired->map(fn ($b) => [$b->item->display_name, $b->batch_no, $b->expires_on->format('d M Y'), $q($b->quantity_remaining), $this->n($b->quantity_remaining * $b->unit_cost)])->values(), false, 'Blocked from dispensing. Write these off under Pharmacy › Batches and expiry.', [3, 4]),
                $this->section('Expiring within 90 days', ['Item', 'Batch', 'Expires', 'Days left', 'Quantity', 'Value (₦)'], $soon->map(fn ($b) => [$b->item->display_name, $b->batch_no, $b->expires_on->format('d M Y'), $b->daysToExpiry(), $q($b->quantity_remaining), $this->n($b->quantity_remaining * $b->unit_cost)])->values(), false, null, [3, 4, 5]),
                $this->section('Stock valuation by category', ['Category', 'Items', 'Value (₦)'], $batches->groupBy(fn ($b) => $b->item->category ?? 'Uncategorised')->map(fn ($g, $c) => [$c, $g->pluck('item_id')->unique()->count(), $g->sum(fn ($b) => $b->quantity_remaining * $b->unit_cost)])->sortByDesc(fn ($r) => $r[2])->map(fn ($r) => [$r[0], $r[1], $this->n($r[2])])->values(), false, null, [1, 2]),
                $this->section('All balances', ['Item', 'Type', 'Unit', 'Usable', 'On shelf', 'Reorder level', 'Value (₦)'], $items->map(fn ($i) => [$i->display_name, ucfirst($i->type), $i->unit, $q($i->usableQty()), $q($i->on_hand ?? 0), $q($i->reorder_level), $this->n($i->usableQty() * $i->unit_cost)]), false, null, [3, 4, 5, 6]),
            ],
        ];
    }

    // ===================================================== 10 immunisation coverage
    protected function immunisationCoverage(): array
    {
        $vaccines = Vaccine::query()->where('is_active', true)->where('is_routine', true)->orderBy('name')->get();
        $classes = SchoolClass::query()->ordered()->get();
        $students = Patient::query()->active()->where('type', 'student')->get(['id', 'school_class_id']);
        // vaccine id => [patient id => doses received]
        $doses = Immunisation::query()->select('vaccine_id', 'patient_id', DB::raw('count(*) as d'))->groupBy('vaccine_id', 'patient_id')->get()
            ->groupBy('vaccine_id')->map(fn ($g) => $g->pluck('d', 'patient_id'));

        $full = fn (Vaccine $v, Collection $pool) => $pool->filter(fn ($p) => ($doses->get($v->id, collect())[$p->id] ?? 0) >= $v->doses_required)->count();

        $rows = $classes->map(function ($c) use ($students, $vaccines, $full) {
            $pool = $students->where('school_class_id', $c->id);

            return array_merge([$c->name, $pool->count()], $vaccines->map(fn ($v) => $pool->count() ? $full($v, $pool).' ('.round($full($v, $pool) / $pool->count() * 100).'%)' : '–')->all());
        });
        $overall = array_merge(['Whole school', $students->count()], $vaccines->map(fn ($v) => $students->count() ? $full($v, $students).' ('.round($full($v, $students) / $students->count() * 100).'%)' : '–')->all());

        return [
            'stats' => collect([['Active students', $students->count()]])->merge($vaccines->map(fn ($v) => [$v->name, $students->count() ? round($full($v, $students) / $students->count() * 100).'%' : '–']))->all(),
            'sections' => [$this->section('Fully vaccinated, by class', array_merge(['Class', 'Students'], $vaccines->pluck('name')->all()), $rows->push($overall), false, 'Counts students who have received every required dose of the vaccine. Routine vaccines only.', range(1, $vaccines->count() + 1))],
        ];
    }

    // ============================================================= 11 staff activity
    protected function staffActivity(array $f): array
    {
        $users = User::query()->where('school_id', auth()->user()->school_id)->with('role')->orderBy('name')->get();
        $visits = Visit::query()->whereBetween('arrived_at', [$f['from'], $f['to']])->where('status', 'completed')->select('attended_by', DB::raw('count(*) as c'))->groupBy('attended_by')->pluck('c', 'attended_by');
        $notes = ClinicalNote::query()->whereBetween('created_at', [$f['from'], $f['to']])->select('author_id', DB::raw('count(*) as c'))->groupBy('author_id')->pluck('c', 'author_id');
        $disp = Dispensing::query()->whereBetween('dispensed_at', [$f['from'], $f['to']])->select('dispensed_by', DB::raw('count(*) as c'), DB::raw('count(distinct prescription_item_id) as rx'))->groupBy('dispensed_by')->get()->keyBy('dispensed_by');
        $vitals = DB::table('vitals')->where('school_id', auth()->user()->school_id)->whereBetween('recorded_at', [$f['from'], $f['to']])->select('recorded_by', DB::raw('count(*) as c'))->groupBy('recorded_by')->pluck('c', 'recorded_by');
        $adm = SickbayAdmission::query()->whereBetween('admitted_at', [$f['from'], $f['to']])->select('admitted_by', DB::raw('count(*) as c'))->groupBy('admitted_by')->pluck('c', 'admitted_by');

        $rows = $users->map(fn ($u) => [$u->name, $u->role?->name ?? '–', $visits[$u->id] ?? 0, $vitals[$u->id] ?? 0, $notes[$u->id] ?? 0, $disp[$u->id]->rx ?? 0, $adm[$u->id] ?? 0])
            ->filter(fn ($r) => array_sum(array_slice($r, 2)) > 0)->sortByDesc(fn ($r) => array_sum(array_slice($r, 2)))->values();

        return [
            'stats' => [['Staff active', $rows->count()], ['Visits completed', $rows->sum(2)], ['Prescription lines dispensed', $rows->sum(5)]],
            'sections' => [$this->section('Activity per staff member', ['Staff', 'Role', 'Visits handled', 'Vital sets recorded', 'Notes written', 'Drugs dispensed', 'Sick bay admissions'], $rows, false, null, [2, 3, 4, 5, 6])],
        ];
    }
}
