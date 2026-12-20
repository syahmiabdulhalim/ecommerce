<?php

namespace App\Models;

use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[UseFactory(StoreFactory::class)]
#[Hidden(['demo_password'])]
class Store extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_template' => 'boolean',
            'is_demo' => 'boolean',
            'last_activity_at' => 'datetime',
            'keep_until' => 'datetime',
            'demo_password' => 'encrypted',
        ];
    }

    public function settings(): HasOne
    {
        return $this->hasOne(StoreSettings::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** When a demo store goes: after the idle TTL, or at keep_until if that is later. */
    public function expiresAt(): ?Carbon
    {
        if (! $this->is_demo || $this->last_activity_at === null) {
            return null;
        }
        $idle = $this->last_activity_at->copy()->addHours(config('store.demo.ttl_hours'));

        return $this->keep_until?->gt($idle) ? $this->keep_until : $idle;
    }

    public function isExpired(): bool
    {
        return $this->expiresAt()?->isPast() ?? false;
    }
}
