<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Generates a slug from `name`, unique within the current store (scope applies via BelongsToStore). */
trait HasStoreSlug
{
    public static function bootHasStoreSlug(): void
    {
        // Registered after BelongsToStore's creating hook, so the store scope is already right.
        static::creating(function ($model) {
            if (filled($model->slug)) {
                return;
            }
            $base = Str::slug($model->name) ?: 'item';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "$base-$i";
            }
            $model->slug = $slug;
        });
    }
}
