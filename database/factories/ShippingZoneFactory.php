<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ShippingZone> */
class ShippingZoneFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => app(CurrentStore::class)->has() ? app(CurrentStore::class)->id() : Store::factory(),
            'name' => fake()->unique()->city(),
            'type' => 'delivery',
            'fee_minor' => 10000,
            'is_active' => true,
            'sort' => 0,
        ];
    }
}
