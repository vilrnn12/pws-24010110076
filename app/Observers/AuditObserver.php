<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditObserver
{
    private const EXCLUDED_COLUMNS = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', $this->allChanges($model, null));
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $column => $value) {
            if (in_array($column, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }

            $changes[$column] = [
                'old' => $model->getOriginal($column),
                'new' => $model->getAttribute($column),
            ];
        }

        if ($changes !== []) {
            $this->write($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', $this->allChanges($model, null, deleted: true));
    }

    public function restored(Model $model): void
    {
        $this->write($model, 'restored', $this->allChanges($model, null));
    }

    private function allChanges(Model $model, mixed $old, bool $deleted = false): array
    {
        $changes = [];

        foreach ($model->getAttributes() as $column => $value) {
            if (in_array($column, self::EXCLUDED_COLUMNS, true)) {
                continue;
            }

            $changes[$column] = [
                'old' => $deleted ? $model->getAttribute($column) : $old,
                'new' => $deleted ? null : $model->getAttribute($column),
            ];
        }

        return $changes;
    }

    private function write(Model $model, string $action, array $changes): void
    {
        Log::channel('audit')->info(Str::singular($model->getTable()).'.'.$action, [
            'user_id' => auth('api')->id(),
            'id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}
