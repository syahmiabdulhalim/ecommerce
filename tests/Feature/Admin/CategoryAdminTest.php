<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

class CategoryAdminTest extends AdminTestCase
{
    public function test_category_with_parent_and_sort(): void
    {
        app(CurrentStore::class)->set($this->store);
        $parent = Category::first();
        $this->actingAs($this->userWithRole('owner'))->post($this->url('/categories'), ['name' => 'Sub Cat', 'parent_id' => $parent->id, 'sort' => 7, 'is_active' => true])
            ->assertSessionHasNoErrors()->assertRedirect($this->url('/categories'));
        $c = Category::where('name', 'Sub Cat')->firstOrFail();
        $this->assertSame($parent->id, $c->parent_id);
        $this->assertSame(7, $c->sort);
        $this->assertSame('sub-cat', $c->slug);
    }

    public function test_category_picture_is_optional_validated_and_stored_in_three_sizes(): void
    {
        app(CurrentStore::class)->set($this->store);
        $owner = $this->userWithRole('owner');
        $c = Category::where('name', 'Fresh Fruit')->firstOrFail();
        $this->actingAs($owner)->put($this->url("/categories/{$c->id}"), ['name' => 'Fresh Fruit', 'sort' => 1, 'image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
        $this->actingAs($owner)->put($this->url("/categories/{$c->id}"), ['name' => 'Fresh Fruit', 'sort' => 1, 'image' => UploadedFile::fake()->image('fruit.jpg', 600, 600)])
            ->assertSessionHasNoErrors();
        $path = $c->fresh()->image_path;
        $this->assertStringStartsWith("stores/{$this->store->id}/categories/", $path);
        foreach (['sm', 'md', 'lg'] as $size) {
            Storage::disk('public')->assertExists(str_replace('_lg.webp', "_$size.webp", $path));
        }
        // saving without a file keeps the picture
        $this->actingAs($owner)->put($this->url("/categories/{$c->id}"), ['name' => 'Fruit', 'sort' => 1])->assertSessionHasNoErrors();
        $this->assertSame($path, $c->fresh()->image_path);
        $this->get('/s/'.$this->store->ref_code)->assertSee($c->fresh()->imageUrl('sm'), false);
    }

    public function test_parent_cannot_be_self_or_descendant(): void
    {
        app(CurrentStore::class)->set($this->store);
        $a = Category::factory()->create();
        $b = Category::factory()->create(['parent_id' => $a->id]);
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->put($this->url("/categories/{$a->id}"), ['name' => 'A', 'parent_id' => $a->id, 'sort' => 0])->assertSessionHasErrors('parent_id');
        $this->actingAs($owner)->put($this->url("/categories/{$a->id}"), ['name' => 'A', 'parent_id' => $b->id, 'sort' => 0])->assertSessionHasErrors('parent_id');
        $this->actingAs($owner)->get($this->url("/categories/{$a->id}/edit"))->assertInertia(fn (Assert $p) => $p
            ->where('parents', fn ($list) => collect($list)->pluck('id')->doesntContain($a->id) && collect($list)->pluck('id')->doesntContain($b->id)));
        $this->assertNull($a->fresh()->parent_id);
    }

    public function test_other_store_parent_and_category_rejected(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = Category::factory()->create();
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->post($this->url('/categories'), ['name' => 'X', 'parent_id' => $foreign->id, 'sort' => 0])->assertSessionHasErrors('parent_id');
        $this->actingAs($owner)->get($this->url("/categories/{$foreign->id}/edit"))->assertNotFound();
        $this->actingAs($owner)->delete($this->url("/categories/{$foreign->id}"))->assertNotFound();
    }

    public function test_viewer_can_list_not_write_and_delete_works(): void
    {
        app(CurrentStore::class)->set($this->store);
        $c = Category::factory()->create();
        $this->actingAs($this->userWithRole('viewer'))->get($this->url('/categories'))->assertOk();
        $this->actingAs($this->userWithRole('viewer'))->delete($this->url("/categories/{$c->id}"))->assertForbidden();
        $this->actingAs($this->userWithRole('staff'))->delete($this->url("/categories/{$c->id}"))->assertRedirect();
        $this->assertNull(Category::find($c->id));
    }

    public function test_invalid_category_input_is_rejected(): void
    {
        $this->actingAs($this->userWithRole('owner'))->post($this->url('/categories'), ['name' => '', 'sort' => 'x', 'parent_id' => 'abc', 'description' => str_repeat('d', 6000)])
            ->assertSessionHasErrors(['name', 'sort', 'parent_id', 'description']);
        $this->actingAs($this->userWithRole('owner'))->post($this->url('/categories'), ['name' => str_repeat('n', 300), 'sort' => 0])->assertSessionHasErrors('name');
    }

    public function test_view_renders_the_edit_form_read_only_for_every_role(): void
    {
        app(CurrentStore::class)->set($this->store);
        $c = Category::factory()->create();
        $owner = $this->userWithRole('owner');
        $edit = $this->actingAs($owner)->get($this->url("/categories/{$c->id}/edit"))->viewData('page')['props'];
        $show = $this->actingAs($owner)->get($this->url("/categories/{$c->id}"))->assertInertia(fn (Assert $a) => $a->component('Categories/Edit')->where('readonly', true))->viewData('page')['props'];
        foreach (['category', 'parents', 'urls'] as $k) {
            $this->assertSame($edit[$k], $show[$k], $k);
        }

        $viewer = $this->userWithRole('viewer');
        $this->actingAs($viewer)->get($this->url("/categories/{$c->id}"))->assertOk();
        $this->actingAs($viewer)->put($this->url("/categories/{$c->id}"), ['name' => 'X', 'sort' => 0])->assertForbidden();
        $this->actingAs($viewer)->delete($this->url("/categories/{$c->id}"))->assertForbidden();

        $this->actingAs($owner)->get($this->url('/categories/999999'))->assertNotFound();
        app(CurrentStore::class)->set(Store::factory()->create());
        $foreign = Category::factory()->create();
        $this->actingAs($owner)->get($this->url("/categories/{$foreign->id}"))->assertNotFound();
    }
}
