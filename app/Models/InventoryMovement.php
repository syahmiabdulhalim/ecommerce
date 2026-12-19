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
        static::creating(fn (self $m) => self::assertSameStore(ProductVariant::class, $m->variant_id, $m->store_id, 'Variant'));
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
