<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasStoreSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ProductFactory::class)]
class Product extends Model
{
    use BelongsToStore, HasFactory, HasStoreSlug;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'sale_price_minor' => 'integer',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_featured' => 'boolean',
            'allow_preorder' => 'boolean',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort')->orderBy('id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /** Only the sole path for writing the pivot: every id must be a current-store category. */
    public function syncCategories(array $ids): void
    {
        foreach ($ids as $id) {
            self::assertSameStore(Category::class, $id, $this->store_id, 'Category');
        }
        $this->categories()->sync($ids);
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('status', 'active');
    }

    public function scopeInStock(Builder $q): void
    {
        $q->where(fn ($w) => $w->where('allow_preorder', true)->orWhereHas('variants', fn ($v) => $v->where('stock', '>', 0)));
    }

    /** List pages call this so cards need no extra queries. */
    public function scopeForCards(Builder $q): void
    {
        $q->with(['variants', 'images']);
    }

    /** First buyable variant, else the first one; variants get this product set so isAvailable() does not query. */
    public function defaultVariant(): ?ProductVariant
    {
        $this->variants->each->setRelation('product', $this);

        return $this->variants->first(fn ($v) => $v->isAvailable()) ?? $this->variants->first();
    }

    public function isAvailable(): bool
    {
        return $this->defaultVariant()?->isAvailable() ?? false;
    }
}
