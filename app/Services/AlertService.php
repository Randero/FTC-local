<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\Item;
use App\Models\MedicationAdministration;
use App\Models\Prescription;
use App\Models\Requisition;
use App\Models\SickbayAdmission;
use App\Models\StockBatch;
use App\Models\User;
use App\Models\Visit;
use App\Support\Settings;

/**
 * Builds the alert list behind the notification bell and the dashboard alerts panel.
 * Each alert: ['key','level' => danger|warning|info,'icon','title','detail','url','count'].
 */
class AlertService
{
    public function for(User $user): array
    {
        $alerts = [];

        if ($user->hasPermission('pharmacy.view') || $user->hasPermission('alerts.view')) {
            array_push($alerts, ...$this->stockAlerts($user));
        }

        if ($user->hasPermission('visits.view') || $user->hasPermission('alerts.view')) {
            if ($user->hasPermission('visits.view')) {
                array_push($alerts, ...$this->followUpAlerts());
            }
        }

        if ($user->hasPermission('sickbay.manage') || $user->hasPermission('alerts.view') || $user->hasPermission('sickbay.status')) {
            array_push($alerts, ...$this->sickbayAlerts($user));
        }

        if ($user->hasPermission('pharmacy.dispense')) {
            $pending = Prescription::query()->whereIn('status', ['pending', 'partial'])->count();
            if ($pending) {
                $alerts[] = $this->alert('rx', 'info', 'pill', "$pending prescription".($pending > 1 ? 's' : '').' waiting to be dispensed', 'Open the dispensing queue', route('prescriptions.index'), $pending);
            }
        }

        if ($user->hasPermission('medication.administer')) {
            $due = MedicationAdministration::query()->where('status', 'pending')->where('scheduled_at', '<=', now()->addMinutes(30))->whereDate('scheduled_at', today())->count();
            if ($due) {
                $alerts[] = $this->alert('meds', 'warning', 'clock', "$due medication dose".($due > 1 ? 's' : '').' due or overdue', 'Medication round', route('medication.round'), $due);
            }
        }

        if ($user->hasPermission('pharmacy.approve')) {
            $n = Requisition::query()->where('status', 'submitted')->count();
            if ($n) {
                $alerts[] = $this->alert('req', 'info', 'clipboard-list', "$n requisition".($n > 1 ? 's' : '').' awaiting approval', 'Review and approve', route('requisitions.index', ['status' => 'submitted']), $n);
            }
        }

        if ($user->hasPermission('lab.result')) {
            $n = \App\Models\LabRequest::query()->whereIn('status', ['requested', 'collected'])->count();
            if ($n) {
                $alerts[] = $this->alert('lab', 'info', 'flask-conical', "$n laboratory request".($n > 1 ? 's' : '').' waiting', 'Open the laboratory', route('lab.index'), $n);
            }
        }

        if ($user->hasPermission('backups.manage')) {
            // a gentle reminder only: nothing is shown until the last backup is more than N days old
            $days = (int) config('clinic.backup_reminder_days', 5);
            $last = Backup::query()->where('status', 'success')->latest('created_at')->first();
            $since = $last?->created_at ?? \App\Models\School::current()->created_at;
            if ($since && $since->lt(now()->subDays($days))) {
                $alerts[] = $this->alert('backup', 'info', 'database-backup', $last ? 'Backup reminder: the last backup was '.$last->created_at->diffForHumans() : 'Backup reminder: no backup has been made yet', 'Back up now', route('backups.index'));
            }
        }

        usort($alerts, fn ($a, $b) => ['danger' => 0, 'warning' => 1, 'info' => 2][$a['level']] <=> ['danger' => 0, 'warning' => 1, 'info' => 2][$b['level']]);

        return $alerts;
    }

    public function stockAlerts(User $user): array
    {
        $alerts = [];
        $url = $user->hasPermission('pharmacy.view') ? null : '#';

        $low = Item::query()->active()->withBalances()->get()->filter(fn ($i) => $i->reorder_level > 0 && $i->usableQty() <= $i->reorder_level);
        if ($low->isNotEmpty()) {
            $out = $low->filter(fn ($i) => $i->usableQty() <= 0)->count();
            $alerts[] = $this->alert('low', $out ? 'danger' : 'warning', 'package-minus',
                $low->count().' item'.($low->count() > 1 ? 's' : '').' below reorder level',
                $out ? "$out out of stock. ".$low->take(3)->pluck('generic_name')->implode(', ').($low->count() > 3 ? '…' : '') : $low->take(3)->pluck('generic_name')->implode(', ').($low->count() > 3 ? '…' : ''),
                $url ?? route('items.index', ['stock' => 'low']), $low->count());
        }

        $expired = StockBatch::query()->expired()->where('quantity_remaining', '>', 0)->count();
        if ($expired) {
            $alerts[] = $this->alert('expired', 'danger', 'calendar-x', "$expired expired batch".($expired > 1 ? 'es' : '').' still in stock', 'Blocked from dispensing. Write them off.', $url ?? route('batches.index', ['band' => 'expired']), $expired);
        }

        $days = Settings::expiryDays();
        $prev = 0;
        foreach (array_reverse($days) as $limit) {
            $n = StockBatch::query()->where('quantity_remaining', '>', 0)->whereDate('expires_on', '>=', today()->addDays($prev))->whereDate('expires_on', '<=', today()->addDays($limit))->count();
            if ($n) {
                $alerts[] = $this->alert("exp$limit", $limit <= 30 ? 'danger' : 'warning', 'hourglass', "$n batch".($n > 1 ? 'es' : '')." expiring within $limit days", 'Use or return before expiry', $url ?? route('batches.index', ['band' => 'd'.$limit]), $n);
            }
            $prev = $limit + 1;
        }

        return $alerts;
    }

    public function followUpAlerts(): array
    {
        $grace = (int) Settings::get('followup_grace_days', 0);
        $n = Visit::query()->whereNotNull('follow_up_date')->whereNull('follow_up_done_at')->whereDate('follow_up_date', '<', today()->subDays($grace))->count();

        return $n ? [$this->alert('followup', 'warning', 'calendar-clock', "$n overdue follow-up".($n > 1 ? 's' : ''), 'Students who have not come back for review', route('followups.index'), $n)] : [];
    }

    public function sickbayAlerts(User $user): array
    {
        $hours = (int) Settings::get('sickbay_alert_hours', 24);
        $long = SickbayAdmission::query()->with('patient')->where('status', 'admitted')->where('admitted_at', '<=', now()->subHours($hours))->get();
        if ($long->isEmpty()) {
            return [];
        }
        $names = $user->hasPermission('sickbay.manage') ? $long->take(3)->map(fn ($a) => $a->patient->full_name)->implode(', ') : 'Longer than '.$hours.' hours';
        $to = $user->hasPermission('sickbay.manage') ? route('sickbay.index') : route('sickbay.status');

        return [$this->alert('longstay', 'warning', 'bed-double', $long->count().' in sick bay over '.$hours.' hours', $names, $to, $long->count())];
    }

    protected function alert(string $key, string $level, string $icon, string $title, string $detail, string $url, int $count = 1): array
    {
        return compact('key', 'level', 'icon', 'title', 'detail', 'url', 'count');
    }
}
