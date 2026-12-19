<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Writes an append-only audit_logs row on create/update/delete/restore.
 * Secrets are never written to the log.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            $model->recordAudit('created', null, $model->getAttributes());
        });

        static::updated(function (Model $model) {
            $changes = Arr::except($model->getChanges(), ['updated_at']);
            if ($changes === []) {
                return;
            }

            $model->recordAudit('updated', Arr::only($model->getOriginal(), array_keys($changes)), $changes);
        });

        static::deleted(function (Model $model) {
            $model->recordAudit('deleted', $model->getOriginal(), null);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model) {
                $model->recordAudit('restored', null, $model->getAttributes());
            });
        }
    }

    protected function recordAudit(string $action, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => static::class,
            'auditable_id' => $this->getKey(),
            'old' => $old === null ? null : Arr::except($old, ['password', 'remember_token']),
            'new' => $new === null ? null : Arr::except($new, ['password', 'remember_token']),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
