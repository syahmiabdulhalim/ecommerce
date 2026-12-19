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

        // A preset store_id is trusted only when no current store is set (seeders/cloner).
        static::creating(function ($model) {
            $current = app(CurrentStore::class);
            if ($current->has()) {
                $model->store_id = $current->id();
            }
        });

        static::updating(function ($model) {
            if (app(CurrentStore::class)->has() && $model->isDirty('store_id')) {
                throw new \LogicException('store_id cannot be changed.');
            }
        });
    }

    /** Child rows may only reference a parent row of the same store. */
    protected static function assertSameStore(string $parentClass, mixed $id, int|string $storeId, string $what): void
    {
        if ($id === null) {
            return;
        }
        $parentStore = $parentClass::withoutGlobalScopes()->whereKey($id)->value('store_id');
        if ($parentStore === null || (int) $parentStore !== (int) $storeId) {
            throw new \LogicException("$what must belong to the same store.");
        }
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
