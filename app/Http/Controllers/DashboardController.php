<?php

namespace App\Http\Controllers;

use App\Models\Backup;
use App\Models\Item;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Referral;
use App\Models\SickbayAdmission;
use App\Models\StockBatch;
use App\Models\StockMovement;
use App\Models\Term;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitDiagnosis;
use App\Services\AlertService;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** One dashboard, five faces: clinical (nurse / doctor), pharmacy, management (principal), notices (teachers) and records. */
class DashboardController extends Controller
{
    public function __construct(protected AlertService $alerts) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 17 ? 'Good afternoon' : 'Good evening');
        $base = ['user' => $user, 'greeting' => $greeting, 'alerts' => $this->alerts->for($user)];

        return match (true) {
            $user->hasPermission('visits.view') && $user->hasPermission('patients.medical') => view('dashboard.clinical', $base + $this->clinical($user)),
            $user->hasPermission('pharmacy.view') => view('dashboard.pharmacy', $base + $this->pharmacy()),
            $user->hasPermission('reports.view') => view('dashboard.management', $base + $this->management()),
            $user->hasPermission('notices.view') => view('dashboard.notices', $base + $this->notices($user)),
            default => view('dashboard.basic', $base + ['patientCount' => Patient::query()->active()->count()]),
        };
    }

    // ------------------------------------------------------------------ clinical
    protected function clinical(User $user): array
    {
        $today = today();
        $visitsToday = Visit::query()->onDate($today)->get(['id', 'status', 'outcome', 'priority']);

        $stats = [
            'visits' => $visitsToday->count(),
            'waiting' => $visitsToday->whereIn('status', ['waiting', 'in_triage'])->count(),
            'sickbay' => SickbayAdmission::query()->where('status', 'admitted')->count(),
            'referred' => Referral::query()->whereDate('referred_at', $today)->count(),
            'sent_home' => $visitsToday->where('outcome', 'sent_home')->count(),
        ];
        $beds = ['total' => \App\Models\Bed::query()->where('is_active', true)->count()];

        $queue = Visit::query()->open()->with('patient.schoolClass', 'patient.arm')->queueOrder()->limit(6)->get();

        $recent = Visit::query()->with('patient.schoolClass', 'patient.arm', 'visitDiagnoses.diagnosis')
            ->whereIn('status', ['completed'])->latest('completed_at')->limit(6)->get();

        $followUps = Visit::query()->with('patient.schoolClass', 'patient.arm')->whereNotNull('follow_up_date')->whereNull('follow_up_done_at')
            ->whereDate('follow_up_date', '<=', $today)->orderBy('follow_up_date')->limit(5)->get();

        $admissions = SickbayAdmission::query()->with('patient.schoolClass', 'bed.ward')->where('status', 'admitted')->orderBy('admitted_at')->limit(5)->get();

        return [
            'stats' => $stats,
            'beds' => $beds,
            'queue' => $queue,
            'recent' => $recent,
            'followUps' => $followUps,
            'admissions' => $admissions,
            'charts' => $this->visitCharts(),
            'canBackup' => $user->hasPermission('backups.manage'),
            'lastBackup' => $user->hasPermission('backups.manage') ? Backup::query()->where('status', 'success')->latest('created_at')->first() : null,
            'userCount' => $user->hasPermission('users.manage') ? User::query()->where('school_id', $user->school_id)->where('status', 'active')->count() : null,
        ];
    }

    /** The four charts shared by the clinical and management dashboards. */
    protected function visitCharts(bool $anonymous = false): array
    {
        $from = today()->subDays(13);
        $daily = Visit::query()->whereDate('arrived_at', '>=', $from)->get(['arrived_at'])->groupBy(fn ($v) => $v->arrived_at->format('Y-m-d'))->map->count();
        $days = collect(range(0, 13))->map(fn ($i) => $from->copy()->addDays($i));

        $weeksFrom = today()->startOfWeek()->subWeeks(7);
        $weekly = Visit::query()->whereDate('arrived_at', '>=', $weeksFrom)->get(['arrived_at'])->groupBy(fn ($v) => $v->arrived_at->copy()->startOfWeek()->format('Y-m-d'))->map->count();
        $weeks = collect(range(0, 7))->map(fn ($i) => $weeksFrom->copy()->addWeeks($i));

        $since = today()->subDays(29);
        $complaints = Visit::query()->whereDate('arrived_at', '>=', $since)->whereNull('restricted_category')
            ->select('complaint', DB::raw('count(*) as c'))->groupBy('complaint')->orderByDesc('c')->limit(10)->get();

        $byClass = Visit::query()->join('patients', 'patients.id', '=', 'visits.patient_id')->join('school_classes', 'school_classes.id', '=', 'patients.school_class_id')
            ->whereDate('visits.arrived_at', '>=', $since)
            ->select('school_classes.name', 'school_classes.level', DB::raw('count(*) as c'))->groupBy('school_classes.name', 'school_classes.level')->orderBy('school_classes.level')->get();

        $byHostel = Visit::query()->join('patients', 'patients.id', '=', 'visits.patient_id')->leftJoin('hostels', 'hostels.id', '=', 'patients.hostel_id')
            ->whereDate('visits.arrived_at', '>=', $since)
            ->select(DB::raw("COALESCE(hostels.name, 'Day students') as name"), DB::raw('count(*) as c'))->groupBy('hostels.name')->orderByDesc('c')->get();

        return [
            'daily' => ['type' => 'bar', 'labels' => $days->map(fn ($d) => $d->format('d M'))->all(), 'datasets' => [['label' => 'Visits', 'data' => $days->map(fn ($d) => $daily[$d->format('Y-m-d')] ?? 0)->all(), 'color' => 'blue']]],
            'weekly' => ['type' => 'line', 'labels' => $weeks->map(fn ($d) => 'Wk '.$d->format('d M'))->all(), 'datasets' => [['label' => 'Visits', 'data' => $weeks->map(fn ($d) => $weekly[$d->format('Y-m-d')] ?? 0)->all(), 'color' => 'teal']]],
            'complaints' => ['type' => 'bar', 'horizontal' => true, 'labels' => $complaints->pluck('complaint')->all(), 'datasets' => [['label' => 'Visits', 'data' => $complaints->pluck('c')->all(), 'color' => 'violet']]],
            'byClass' => ['type' => 'bar', 'labels' => $byClass->pluck('name')->all(), 'datasets' => [['label' => 'Visits', 'data' => $byClass->pluck('c')->all(), 'color' => 'amber']]],
            'byHostel' => ['type' => 'doughnut', 'legend' => true, 'labels' => $byHostel->pluck('name')->all(), 'datasets' => [['data' => $byHostel->pluck('c')->all()]]],
        ];
    }

    // ------------------------------------------------------------------ pharmacy
    protected function pharmacy(): array
    {
        $items = Item::query()->active()->withBalances()->get();
        $drugs = $items->where('type', 'drug');
        $low = $items->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level);
        $value = StockBatch::query()->where('quantity_remaining', '>', 0)->selectRaw('COALESCE(SUM(quantity_remaining * unit_cost), 0) as v')->value('v');

        $stats = [
            'items' => $items->count(),
            'low' => $low->count(),
            'out' => $low->filter(fn ($i) => $i->usableQty() <= 0)->count(),
            'expiring' => StockBatch::query()->where('quantity_remaining', '>', 0)->whereDate('expires_on', '>=', today())->whereDate('expires_on', '<=', today()->addDays(30))->count(),
            'expired' => StockBatch::query()->expired()->where('quantity_remaining', '>', 0)->count(),
            'pending_rx' => Prescription::query()->whereIn('status', ['pending', 'partial'])->count(),
            'value' => (float) $value,
        ];

        $since = today()->subDays(29);
        $top = StockMovement::query()->join('items', 'items.id', '=', 'stock_movements.item_id')
            ->where('stock_movements.type', 'dispensed')->whereDate('stock_movements.created_at', '>=', $since)
            ->select('items.generic_name', 'items.strength', DB::raw('SUM(-stock_movements.quantity) as q'))->groupBy('items.generic_name', 'items.strength')->orderByDesc('q')->limit(8)->get();

        return [
            'stats' => $stats,
            'lowItems' => $low->sortBy(fn ($i) => $i->usableQty() / max(1, $i->reorder_level))->take(7),
            'expiringBatches' => StockBatch::query()->with('item')->where('quantity_remaining', '>', 0)->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays(90))->orderBy('expires_on')->limit(7)->get(),
            'recentMovements' => StockMovement::query()->with('item', 'user')->latest('created_at')->limit(7)->get(),
            'topChart' => ['type' => 'bar', 'horizontal' => true, 'labels' => $top->map(fn ($r) => trim($r->generic_name.' '.$r->strength))->all(), 'datasets' => [['label' => 'Dispensed', 'data' => $top->map(fn ($r) => (float) $r->q)->all(), 'color' => 'teal']]],
            'drugCount' => $drugs->count(),
        ];
    }

    // ---------------------------------------------------------------- management
    protected function management(): array
    {
        $term = Term::current();
        $from = $term?->starts_on ?? today()->subDays(90);
        $visits = Visit::query()->whereDate('arrived_at', '>=', $from);

        $diagnoses = VisitDiagnosis::query()->join('visits', 'visits.id', '=', 'visit_diagnoses.visit_id')->join('diagnoses', 'diagnoses.id', '=', 'visit_diagnoses.diagnosis_id')
            ->where('visits.school_id', \App\Models\School::currentId())->whereNull('visits.restricted_category')->whereNull('visits.deleted_at')->whereDate('visits.arrived_at', '>=', $from)
            ->select('diagnoses.name', DB::raw('count(*) as c'))->groupBy('diagnoses.name')->orderByDesc('c')->limit(8)->get();

        return [
            'term' => $term,
            'stats' => [
                'visits' => (clone $visits)->count(),
                'students' => (clone $visits)->distinct()->count('patient_id'),
                'sickbay_now' => SickbayAdmission::query()->where('status', 'admitted')->count(),
                'referrals' => Referral::query()->whereDate('referred_at', '>=', $from)->count(),
                'sent_home' => (clone $visits)->where('outcome', 'sent_home')->count(),
                'admissions' => SickbayAdmission::query()->whereDate('admitted_at', '>=', $from)->count(),
            ],
            'charts' => $this->visitCharts(true),
            'diagnosisChart' => ['type' => 'bar', 'horizontal' => true, 'labels' => $diagnoses->pluck('name')->all(), 'datasets' => [['label' => 'Cases', 'data' => $diagnoses->pluck('c')->all(), 'color' => 'rose']]],
        ];
    }

    // ------------------------------------------------------------------- notices
    protected function notices(User $user): array
    {
        return ['notices' => app(NoticeController::class)->todayFor($user), 'scopeLabel' => $user->assignedClass?->name ?? $user->assignedHouse?->name ?? 'your students'];
    }
}
