<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[UseFactory(ProductImageFactory::class)]
class ProductImage extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        $check = function (self $i) {
            if ($i->isDirty('product_id')) {
                self::assertSameStore(Product::class, $i->product_id, $i->store_id, 'Product');
            }
        };
        static::creating($check);
        static::updating($check);
    }

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Absolute URL of the 'sm' | 'md' | 'lg' file (og:image needs absolute). */
    public function url(string $size): string
    {
        return url(Storage::disk('public')->url($this->{"path_$size"}));
    }
}
