<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    public function definition(): array
    {
        // store_id is filled by BelongsToStore when a CurrentStore is set; otherwise a new store.
        return [
            'store_id' => app(CurrentStore::class)->has() ? app(CurrentStore::class)->id() : Store::factory(),
            'name' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(2),
        ];
    }
}
