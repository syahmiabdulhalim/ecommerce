<?php

namespace Database\Factories;

use App\Models\Store;
use App\Models\StoreSettings;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoreSettings> */
class StoreSettingsFactory extends Factory
{
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'business_name' => fake()->company(),
            'currency_code' => 'GMD',
            'currency_format' => '{code} {amount}',
            'currency_symbol' => 'D',
            'currency_display_decimals' => 0,
            'phone_country_code' => '220',
            'timezone' => 'Africa/Banjul',
            'locale' => 'en',
        ];
    }
}
