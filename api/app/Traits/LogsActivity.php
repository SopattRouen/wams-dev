<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

trait LogsActivity
{
    protected static function shouldLog($model)
    {
        return true;
    }

    protected static function bootLogsActivity()
    {
        // For create
        static::created(function ($model) {
            if (! self::shouldLog($model)) {
                Log::info('Skipping log for model', ['model' => get_class($model)]);

                return;
            }

            $data = $model->getAttributes();
            $attributes = defined(get_class($model).'::LOG_ATTRIBUTES') ? $model::LOG_ATTRIBUTES : '*';

            // Filter attributes if not using '*'
            if ($attributes !== '*') {
                $data = array_intersect_key($data, array_flip($attributes));
                $changedFields = array_keys($data);
            } else {
                $changedFields = array_keys($data);
            }

            $model->logActivity('created', [
                'old' => [],
                'new' => $data,
                'changed_fields' => $changedFields,
            ], 1);
        });

        // For update
        static::saving(function ($model) {
            if (! self::shouldLog($model)) {
                Log::info('Skipping log for model', ['model' => get_class($model)]);

                return;
            }

            if ($model->exists) {
                $dirty = $model->getDirty();
                $attributes = defined(get_class($model).'::LOG_ATTRIBUTES') ? $model::LOG_ATTRIBUTES : '*';

                if ($attributes !== '*') {
                    $dirty = array_intersect_key($dirty, array_flip($attributes));
                }

                $changedFields = array_keys($dirty);

                $old = $attributes === '*' ? $model->getOriginal() : array_intersect_key($model->getOriginal(), array_flip($attributes));
                $new = $attributes === '*' ? $model->getAttributes() : array_intersect_key($model->getAttributes(), array_flip($attributes));

                $model->logActivity('updated', [
                    'old' => $old,
                    'new' => $new,
                    'changed_fields' => $changedFields,
                ], ! empty($dirty) ? 1 : 0);
            }
        });

        // For delete
        static::deleting(function ($model) {
            if (! self::shouldLog($model)) {
                Log::info('Skipping log for model', ['model' => get_class($model)]);

                return;
            }

            $data = $model->getAttributes();
            $attributes = defined(get_class($model).'::LOG_ATTRIBUTES') ? $model::LOG_ATTRIBUTES : '*';

            if ($attributes !== '*') {
                $data = array_intersect_key($data, array_flip($attributes));
            }

            $changedFields = array_keys($data);

            $model->logActivity('deleted', [
                'old' => $data,
                'new' => [],
                'changed_fields' => $changedFields,
            ], 1);
        });
    }

    public static function logDirectUpdate($query, $attributes)
    {
        // Get affected models
        $user = JWTAuth::user();
        $affected = clone $query;
        $models = $affected->get();

        foreach ($models as $model) {
            if (! self::shouldLog($model)) {
                Log::info('Skipping direct update log for model', ['model' => get_class($model)]);

                continue;
            }

            $oldData = $model->getAttributes();
            $newData = array_merge($oldData, $attributes);
            $changedFields = array_keys(array_intersect_key($attributes, $oldData));

            DB::table('model_logs')->insert([
                'model_type' => get_class($model),
                'model_id' => $model->getKey(),
                'event' => 'updated',
                'changes' => json_encode([
                    'old' => $oldData,
                    'new' => $newData,
                    'changed_fields' => $changedFields,
                ]),
                'is_different' => 1,
                'user_id' => $user->id ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Perform the actual update
        return $query->update($attributes);
    }

    protected function logActivity($event, array $changes, $isDifferent)
    {
        $user = JWTAuth::user();
        DB::table('model_logs')->insert([
            'model_type' => get_class($this),
            'model_id' => $this->getKey(),
            'event' => $event,
            'changes' => json_encode($changes),
            'is_different' => $isDifferent,
            'user_id' => $user->id ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
