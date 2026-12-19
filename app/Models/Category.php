<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected static function booted(): void
    {
        // Registered after the trait's creating hook, so store_id is already final here.
        $check = function (self $c) {
            if ($c->parent_id !== null && $c->isDirty('parent_id')
                && self::withoutGlobalScopes()->whereKey($c->parent_id)->value('store_id') !== $c->store_id) {
                throw new \LogicException('Parent category must belong to the same store.');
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
}
