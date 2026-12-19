<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasStoreSlug;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    use BelongsToStore, HasFactory, HasStoreSlug;

    protected $guarded = [];

    protected static function booted(): void
    {
        // Registered after the trait's creating hook, so store_id is already final here.
        $check = function (self $c) {
            if ($c->isDirty('parent_id')) {
                self::assertSameStore(self::class, $c->parent_id, $c->store_id, 'Parent category');
            }
        };
        static::creating($check);
        static::updating($check);
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** image_path is the 'lg' file ImageStore wrote; 'sm' and 'md' sit beside it with the same name. */
    public function imageUrl(string $size): ?string
    {
        return $this->image_path ? url(Storage::disk('public')->url(str_replace('_lg.webp', "_$size.webp", $this->image_path))) : null;
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
