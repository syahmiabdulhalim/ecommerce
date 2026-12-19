<?php

namespace App\Models\Concerns;

use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        // With no current store the scope does not filter: seeders and the demo cloner rely on this to work across stores.
        static::addGlobalScope('store', function (Builder $q) {
            $current = app(CurrentStore::class);
            if ($current->has()) {
                $q->where($q->getModel()->getTable().'.store_id', $current->id());
            }
        });

        static::creating(function ($model) {
            $current = app(CurrentStore::class);
            if ($model->store_id === null && $current->has()) {
                $model->store_id = $current->id();
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
