<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductImage> */
class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        $n = fake()->unique()->slug(2);

        return [
            'product_id' => Product::factory(),
            'store_id' => fn (array $a) => \App\Models\Product::withoutGlobalScopes()->find($a['product_id'])->store_id,
            'path_sm' => "products/$n-sm.webp",
            'path_md' => "products/$n-md.webp",
            'path_lg' => "products/$n-lg.webp",
            'alt' => $n,
        ];
    }
}
