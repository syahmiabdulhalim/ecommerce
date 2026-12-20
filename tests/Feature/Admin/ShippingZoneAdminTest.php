<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Support\Str;

class ShippingZoneAdminTest extends AdminTestCase
{
    private function owner()
    {
        return $this->actingAs($this->userWithRole('owner'));
    }

    private function body(array $over = []): array
    {
        return $over + ['name' => 'Brufut', 'type' => 'delivery', 'fee' => '150.50', 'eta_text' => 'Same day', 'is_active' => true, 'sort' => 3, 'pickup_address' => '', 'pickup_hours' => ''];
    }

    public function test_create_update_with_money_parse_and_audit(): void
    {
        $this->owner()->post($this->url('/shipping'), $this->body())->assertSessionHasNoErrors();
        app(CurrentStore::class)->set($this->store);
        $z = ShippingZone::where('name', 'Brufut')->firstOrFail();
        $this->assertSame(15050, $z->fee_minor);
        $this->owner()->put($this->url("/shipping/{$z->id}"), $this->body(['fee' => '0', 'is_active' => false]))->assertSessionHasNoErrors();
        $this->assertSame(0, $z->fresh()->fee_minor);
        $this->assertFalse($z->fresh()->is_active);
        $this->assertSame(2, AuditLog::where('subject_type', ShippingZone::class)->where('subject_id', $z->id)->count());
    }

    public function test_invalid_zone_input(): void
    {
        $this->owner()->post($this->url('/shipping'), $this->body(['name' => '', 'fee' => '-1', 'type' => 'drone', 'sort' => 'x']))
            ->assertSessionHasErrors(['name', 'fee', 'type', 'sort']);
        $this->owner()->post($this->url('/shipping'), $this->body(['name' => str_repeat('n', 81), 'fee' => '1.234', 'eta_text' => str_repeat('e', 81)]))
            ->assertSessionHasErrors(['name', 'fee', 'eta_text']);
    }

    public function test_inactive_zone_hidden_from_checkout(): void
    {
        app(CurrentStore::class)->set($this->store);
        $z = ShippingZone::active()->firstOrFail();
        $this->owner()->put($this->url("/shipping/{$z->id}"), $this->body(['name' => $z->name, 'is_active' => false, 'type' => $z->type]))->assertSessionHasNoErrors();
        $this->get('/s/'.$this->store->ref_code.'/checkout')->assertViewHas('zones', fn ($zs) => $zs->doesntContain('id', $z->id) && $zs->isNotEmpty());
    }

    public function test_referenced_zone_is_deactivated_not_deleted_and_free_zone_is_deleted(): void
    {
        app(CurrentStore::class)->set($this->store);
        $used = ShippingZone::factory()->create();
        $free = ShippingZone::factory()->create();
        Order::create(['number' => 'ORD-'.Str::upper(Str::random(6)), 'status' => 'pending_payment', 'buyer_name' => 'A', 'buyer_phone' => '+2207012345', 'shipping_zone_id' => $used->id,
            'shipping_snapshot' => ['zone_name' => $used->name], 'subtotal_minor' => 100, 'shipping_minor' => 0, 'total_minor' => 100, 'currency_code' => 'GMD',
            'payment_method_key' => 'wave', 'idempotency_key' => (string) Str::uuid()]);

        $this->owner()->delete($this->url("/shipping/{$used->id}"))->assertSessionHasNoErrors();
        $this->assertFalse($used->fresh()->is_active);
        $this->owner()->delete($this->url("/shipping/{$free->id}"))->assertSessionHasNoErrors();
        $this->assertNull(ShippingZone::find($free->id));
    }

    public function test_other_store_zone_not_found_and_roles(): void
    {
        $other = Store::factory()->create();
        app(CurrentStore::class)->set($other);
        $foreign = ShippingZone::factory()->create();
        $this->owner()->put($this->url("/shipping/{$foreign->id}"), $this->body())->assertNotFound();
        $this->owner()->delete($this->url("/shipping/{$foreign->id}"))->assertNotFound();
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/shipping'))->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->post($this->url('/shipping'), $this->body())->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->put($this->url('/shipping/1'), $this->body())->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->put($this->url('/pages/faq'), ['title' => 'x', 'body' => 'y'])->assertForbidden();
    }

    public function test_page_view_renders_the_edit_form_read_only(): void
    {
        $owner = $this->userWithRole('owner');
        $edit = $this->actingAs($owner)->get($this->url('/pages/faq'))->viewData('page')['props'];
        $show = $this->actingAs($owner)->get($this->url('/pages/faq/view'))->assertInertia(fn (\Inertia\Testing\AssertableInertia $a) => $a->component('Pages/Edit')->where('readonly', true))->viewData('page')['props'];
        foreach (['pageKey', 'page', 'saveUrl', 'editUrl', 'shopUrl'] as $k) {
            $this->assertSame($edit[$k], $show[$k], $k);
        }
        $this->actingAs($owner)->get($this->url('/pages/nope/view'))->assertNotFound();
        $this->actingAs($this->userWithRole('viewer'))->get($this->url('/pages/faq/view'))->assertForbidden();
    }
}
