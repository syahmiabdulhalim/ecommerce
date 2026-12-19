<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ProductImageFactory::class)]
class ProductImage extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(fn (self $i) => self::assertSameStore(Product::class, $i->product_id, $i->store_id, 'Product'));
    }

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
