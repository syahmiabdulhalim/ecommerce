<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogModelTest extends TestCase
{
    use RefreshDatabase;

    private function as(Store $s): void
    {
        app(CurrentStore::class)->set($s);
    }

    public function test_slug_generated_and_unique_per_store(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $p1 = Product::factory()->create(['name' => 'Rice Bag', 'slug' => null]);
        $p2 = Product::factory()->create(['name' => 'Rice Bag', 'slug' => null]);
        $c1 = Category::factory()->create(['name' => 'Grains', 'slug' => null]);
        $c2 = Category::factory()->create(['name' => 'Grains', 'slug' => null]);
        $this->assertSame('rice-bag', $p1->slug);
        $this->assertSame('rice-bag-2', $p2->slug);
        $this->assertSame(['grains', 'grains-2'], [$c1->slug, $c2->slug]);
        $this->as($b);
        $this->assertSame('rice-bag', Product::factory()->create(['name' => 'Rice Bag', 'slug' => null])->slug);
    }

    public function test_product_gets_default_variant_and_availability(): void
    {
        $this->as(Store::factory()->create());
        $p = Product::factory()->create();
        $v = $p->variants()->sole();
        $this->assertSame('Default', $v->name);
        $v->update(['stock' => 0]);
        $this->assertFalse($v->fresh()->isAvailable());
        $p->update(['allow_preorder' => true]);
        $this->assertTrue($v->fresh()->isAvailable());
        $v->update(['stock' => 3]);
        $p->update(['allow_preorder' => false]);
        $this->assertTrue($v->fresh()->isAvailable());
    }

    public function test_models_are_store_scoped(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $p = Product::factory()->create();
        ProductImage::factory()->create(['product_id' => $p->id]);
        $this->as($b);
        $this->assertSame(0, Product::count() + ProductVariant::count() + ProductImage::count());
    }

    public function test_variant_must_reference_same_store_product(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $p = Product::factory()->create();
        $this->as($b);
        $this->expectException(\LogicException::class);
        ProductVariant::factory()->create(['product_id' => $p->id]);
    }

    public function test_image_must_reference_same_store_product(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $p = Product::factory()->create();
        $this->as($b);
        $this->expectException(\LogicException::class);
        ProductImage::factory()->create(['product_id' => $p->id]);
    }

    public function test_movement_must_reference_same_store_variant(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $v = Product::factory()->create()->variants()->first();
        $this->as($b);
        $this->expectException(\LogicException::class);
        InventoryMovement::create(['variant_id' => $v->id, 'change' => -1, 'reason' => 'manual']);
    }

    public function test_sync_categories_rejects_other_store_category(): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $mine = Category::factory()->create();
        $p = Product::factory()->create();
        $this->as($b);
        $theirs = Category::factory()->create();
        $this->as($a);
        $p->syncCategories([$mine->id]);
        $this->assertSame([$mine->id], $p->categories()->pluck('categories.id')->all());
        $this->expectException(\LogicException::class);
        $p->syncCategories([$mine->id, $theirs->id]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider("reparentCases")]
    public function test_update_cannot_reparent_across_stores(string $model): void
    {
        [$a, $b] = [Store::factory()->create(), Store::factory()->create()];
        $this->as($a);
        $foreign = Product::factory()->create();
        $foreignVariant = $foreign->variants()->first();
        $this->as($b);
        $mine = Product::factory()->create();
        $row = match ($model) {
            'variant' => $mine->variants()->first(),
            'image' => ProductImage::factory()->create(['product_id' => $mine->id]),
            'movement' => InventoryMovement::create(['variant_id' => $mine->variants()->first()->id, 'change' => 1, 'reason' => 'manual']),
        };
        $this->expectException(\LogicException::class);
        $model === 'movement' ? $row->update(['variant_id' => $foreignVariant->id]) : $row->update(['product_id' => $foreign->id]);
    }

    public static function reparentCases(): array
    {
        return ['variant' => ['variant'], 'image' => ['image'], 'movement' => ['movement']];
    }
}
