<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Database\Factories\ShippingZoneFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UseFactory(ShippingZoneFactory::class)]
class ShippingZone extends Model
{
    use BelongsToStore, HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): void
    {
        $q->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
}
