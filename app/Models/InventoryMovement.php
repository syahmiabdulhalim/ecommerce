<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use BelongsToStore;

    protected $guarded = [];

    protected static function booted(): void
    {
        $check = function (self $m) {
            if ($m->isDirty('variant_id')) {
                self::assertSameStore(ProductVariant::class, $m->variant_id, $m->store_id, 'Variant');
            }
        };
        static::creating($check);
        static::updating($check);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
