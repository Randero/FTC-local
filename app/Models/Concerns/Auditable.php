<?php

namespace App\Models\Concerns;

use App\Support\Audit;

/** Records create / update / delete / restore of a model in the audit log with the changed values. */
trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model) {
            Audit::record('create', $model, 'Created '.$model->auditLabel(), null, self::auditValues($model, $model->getAttributes()));
        });

        static::updated(function ($model) {
            $changes = collect($model->getChanges())->except(['updated_at', 'remember_token'])->all();
            if (! $changes) {
                return;
            }
            $old = collect($changes)->mapWithKeys(fn ($v, $k) => [$k => $model->getOriginal($k)])->all();
            Audit::record('update', $model, 'Updated '.$model->auditLabel(), self::auditValues($model, $old), self::auditValues($model, $changes));
        });

        static::deleted(function ($model) {
            $verb = method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting() ? 'Archived' : 'Deleted';
            Audit::record('delete', $model, "$verb ".$model->auditLabel());
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                Audit::record('restore', $model, 'Restored '.$model->auditLabel());
            });
        }
    }

    public function auditLabel(): string
    {
        $name = class_basename($this);
        $name = trim(preg_replace('/(?<!^)[A-Z]/', ' $0', $name));

        return $name.' #'.$this->getKey();
    }

    protected static function auditValues($model, array $values): array
    {
        $hidden = array_merge(['password', 'remember_token'], $model->getHidden());

        return collect($values)->except($hidden)->map(fn ($v) => is_string($v) && mb_strlen($v) > 300 ? mb_substr($v, 0, 300).'…' : $v)->all();
    }
}
