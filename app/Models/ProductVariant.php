<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ProductVariantFactory::class)]
class ProductVariant extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(fn (self $v) => self::assertSameStore(Product::class, $v->product_id, $v->store_id, 'Product'));
    }

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'stock' => 'integer', 'low_stock_threshold' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isAvailable(): bool
    {
        return $this->stock > 0 || $this->product->allow_preorder;
    }
}
