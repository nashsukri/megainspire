<?php

namespace App\Modules\Core\Concerns;

use App\Modules\Core\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Records create/update/delete events in audit_logs. Hidden attributes (passwords, tokens)
 * and timestamps are never written to the log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => $model->writeAudit('created', [], $model->auditableAttributes($model->getAttributes())));

        static::updated(function (Model $model): void {
            $changes = $model->auditableAttributes($model->getChanges());
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            $model->writeAudit('updated', $model->auditableAttributes($old), $changes);
        });

        static::deleted(fn (Model $model) => $model->writeAudit('deleted', $model->auditableAttributes($model->getAttributes()), []));
    }

    /** @param array<string, mixed> $attributes */
    protected function auditableAttributes(array $attributes): array
    {
        $excluded = array_merge($this->getHidden(), ['created_at', 'updated_at', 'remember_token', 'password'], $this->auditExclude ?? []);

        return collect($attributes)
            ->except($excluded)
            ->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format(DATE_ATOM) : $value))
            ->map(fn ($value) => is_string($value) && strlen($value) > 2000 ? mb_substr($value, 0, 2000).'…' : $value)
            ->all();
    }

    /** @param array<string, mixed> $old @param array<string, mixed> $new */
    protected function writeAudit(string $event, array $old, array $new): void
    {
        AuditLog::record($event, $this, $old, $new);
    }
}
