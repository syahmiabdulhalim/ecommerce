<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    private bool $withDefaultVariant = true;

    public function definition(): array
    {
        return [
            'store_id' => app(CurrentStore::class)->has() ? app(CurrentStore::class)->id() : Store::factory(),
            'name' => fake()->unique()->words(3, true),
            'price_minor' => 100000,
            'status' => 'active',
        ];
    }

    /** For tests that supply their own variants. */
    public function bare(): static
    {
        $f = clone $this;
        $f->withDefaultVariant = false;

        return $f;
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $p) {
            if ($this->withDefaultVariant) {
                ProductVariant::factory()->create(['product_id' => $p->id, 'store_id' => $p->store_id]);
            }
        });
    }
}
