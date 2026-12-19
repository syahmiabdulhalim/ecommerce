<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductVariant> */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory()->bare(),
            'store_id' => fn (array $a) => \App\Models\Product::withoutGlobalScopes()->find($a['product_id'])->store_id,
            'name' => 'Default',
            'stock' => 10,
        ];
    }
}
