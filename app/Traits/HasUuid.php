<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Public, non-guessable id for a record (the `uuid` column, added to every
 * table by the create migrations). The integer `id` stays
 * the primary key and is still what foreign keys and joins use; the uuid is
 * what goes into URLs (e.g. /members/9f1c…), so record ids can't be counted
 * or guessed.
 *
 * - New rows get a uuid on create (Postgres also has a column default, which
 *   covers raw DB::table() inserts and pivot attach()/sync()).
 * - Route model binding ({user}, {province}, …) accepts the uuid, and also
 *   the old integer id while config('app.route_allow_integer_id') is true,
 *   so existing clients (mobile, older pages) keep working during the switch.
 */
trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field === null && Str::isUuid((string) $value)) {
            return $this->resolveRouteBindingQuery($this, $value, 'uuid')->first();
        }

        if ($field === null && ! config('app.route_allow_integer_id', true)) {
            return null; // → 404
        }

        return parent::resolveRouteBinding($value, $field);
    }

    public function resolveSoftDeletableRouteBinding($value, $field = null)
    {
        if ($field === null && Str::isUuid((string) $value)) {
            return $this->resolveRouteBindingQuery($this, $value, 'uuid')->withTrashed()->first();
        }

        if ($field === null && ! config('app.route_allow_integer_id', true)) {
            return null;
        }

        return parent::resolveSoftDeletableRouteBinding($value, $field);
    }

    // Scoped bindings (Route::scopeBindings(), e.g. degree/{degree}/specialty/{specialty}).
    public function resolveChildRouteBinding($childType, $value, $field)
    {
        if ($field === null && Str::isUuid((string) $value)) {
            return parent::resolveChildRouteBinding($childType, $value, 'uuid');
        }

        return parent::resolveChildRouteBinding($childType, $value, $field);
    }
}
