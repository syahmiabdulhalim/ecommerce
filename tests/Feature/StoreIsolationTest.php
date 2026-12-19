<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_hides_other_store_rows(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        app(CurrentStore::class)->set($a);
        Category::factory()->create(['name' => 'A-cat']);
        app(CurrentStore::class)->set($b);
        Category::factory()->create(['name' => 'B-cat']);

        $this->assertSame(['B-cat'], Category::pluck('name')->all());
        $this->assertNull(Category::where('name', 'A-cat')->first());
    }

    public function test_creating_sets_store_id_from_current_store(): void
    {
        $b = Store::factory()->create();
        app(CurrentStore::class)->set($b);

        $this->assertSame($b->id, Category::factory()->create()->store_id);
    }

    public function test_no_current_store_does_not_filter(): void
    {
        $a = Store::factory()->create();
        Category::factory()->create(['store_id' => $a->id]);

        $this->assertSame(1, Category::count());
    }

    public function test_demo_store_expires_after_ttl(): void
    {
        $s = Store::factory()->make(['is_demo' => true, 'last_activity_at' => now()->subHours(25)]);
        $this->assertTrue($s->isExpired());
        $s->last_activity_at = now()->subHour();
        $this->assertFalse($s->isExpired());
    }
}
