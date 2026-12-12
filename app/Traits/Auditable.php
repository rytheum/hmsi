<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            static::recordAudit($model, 'created', [
                'new' => static::filterAuditAttributes($model->getAttributes()),
            ]);
        });

        static::updated(function (Model $model) {
            $changes = static::filterAuditAttributes($model->getChanges());
            unset($changes['updated_at']);

            if (empty($changes)) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            static::recordAudit($model, 'updated', [
                'old' => static::filterAuditAttributes($old),
                'new' => $changes,
            ]);
        });

        static::deleted(function (Model $model) {
            static::recordAudit($model, 'deleted', [
                'old' => static::filterAuditAttributes($model->getOriginal()),
            ]);
        });
    }

    protected static function recordAudit(Model $model, string $action, array $diff): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'entity' => $model->getTable(),
            'entity_id' => $model->getKey(),
            'action' => $action,
            'diff' => $diff,
            'changed_at' => now(),
        ]);
    }

    protected static function filterAuditAttributes(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(['password', 'remember_token']));
    }
}
