<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\School;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes the audit trail: who did what, to which record, when, and from which computer.
 * Model create / update / delete events are captured automatically by the Auditable trait;
 * views, prints, exports and logins are logged explicitly with Audit::view() / print() / export() / record().
 */
class Audit
{
    public static bool $enabled = true;

    public static function disable(): void
    {
        self::$enabled = false;
    }

    public static function enable(): void
    {
        self::$enabled = true;
    }

    public static function record(
        string $event,
        ?Model $model = null,
        ?string $description = null,
        ?array $old = null,
        ?array $new = null,
        ?int $patientId = null,
    ): void {
        if (! self::$enabled) {
            return;
        }

        $user = auth()->user();
        $request = self::inWebRequest() ? request() : null;

        AuditLog::query()->create([
            'school_id' => $user?->school_id ?? ($model->school_id ?? School::currentId()),
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? ($request ? null : 'System'),
            'event' => $event,
            'auditable_type' => $model ? $model->getMorphClass() : null,
            'auditable_id' => $model?->getKey(),
            'patient_id' => $patientId ?? self::patientIdOf($model),
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => $request?->ip(),
            'computer' => $request ? self::describeAgent($request->userAgent()) : null,
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'url' => $request ? mb_substr($request->method().' '.$request->path(), 0, 500) : null,
        ]);
    }

    /** Log that a record was opened. Repeated refreshes within two minutes are logged once. */
    public static function view(Model $model, ?string $description = null, ?int $patientId = null): void
    {
        if (! self::$enabled || ! self::inWebRequest()) {
            return;
        }
        $key = 'audit.v.'.$model->getMorphClass().'.'.$model->getKey();
        $last = session($key);
        if ($last && now()->timestamp - $last < 120) {
            return;
        }
        session([$key => now()->timestamp]);

        self::record('view', $model, $description ?? 'Viewed '.class_basename($model).' #'.$model->getKey(), null, null, $patientId);
    }

    public static function print(Model $model, string $what, ?int $patientId = null): void
    {
        self::record('print', $model, "Printed $what", null, null, $patientId);
    }

    public static function export(string $what, array $filters = []): void
    {
        self::record('export', null, "Exported $what", null, $filters ?: null);
    }

    /** True while serving a browser request (and in HTTP tests); false for artisan commands and the scheduler. */
    protected static function inWebRequest(): bool
    {
        return ! app()->runningInConsole() || app()->runningUnitTests();
    }

    public static function patientIdOf(?Model $model): ?int
    {
        if (! $model) {
            return null;
        }
        if (method_exists($model, 'auditPatientId')) {
            return $model->auditPatientId();
        }
        if ($model->getTable() === 'patients') {
            return $model->getKey();
        }

        return $model->getAttribute('patient_id');
    }

    /** "Windows 11 · Chrome" from a user-agent string: enough to tell which clinic computer was used. */
    public static function describeAgent(?string $ua): string
    {
        $ua = (string) $ua;
        $os = match (true) {
            str_contains($ua, 'Windows NT 10') => 'Windows 10/11',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox') => 'Firefox',
            str_contains($ua, 'Chrome') => 'Chrome',
            str_contains($ua, 'Safari') => 'Safari',
            default => 'Unknown browser',
        };

        return "$os · $browser";
    }
}
