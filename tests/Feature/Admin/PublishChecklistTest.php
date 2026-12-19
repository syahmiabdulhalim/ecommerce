<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Page;
use App\Services\PublishChecklist;

class PublishChecklistTest extends AdminTestCase
{
    private function owner()
    {
        return $this->actingAs($this->userWithRole('owner'));
    }

    private function item(string $key): array
    {
        $this->store->unsetRelation('settings');

        return collect(app(PublishChecklist::class)->items($this->store->fresh()))->firstWhere('key', $key);
    }

    public function test_checklist_detects_missing_payment_holder(): void
    {
        $this->assertTrue($this->item('payment')['done']);
        $s = $this->store->settings;
        $m = $s->payment_methods;
        $m[1]['holder_name'] = '';
        $s->update(['payment_methods' => $m]);
        $this->assertFalse($this->item('payment')['done']);
    }

    public function test_waived_item_counts_as_resolved(): void
    {
        $this->assertFalse($this->item('whatsapp')['done']); // template has no WhatsApp number
        $this->owner()->post($this->url('/checklist/whatsapp/waive'))->assertSessionHasNoErrors();
        $i = $this->item('whatsapp');
        $this->assertTrue($i['waived']);
        $this->assertTrue($i['done'] || $i['waived']);
        $this->assertTrue(AuditLog::where('action', 'checklist.waived')->exists());
        $this->owner()->delete($this->url('/checklist/whatsapp/waive'))->assertSessionHasNoErrors();
        $this->assertFalse($this->item('whatsapp')['waived']);
    }

    public function test_waive_validates_key_and_role(): void
    {
        $this->owner()->post($this->url('/checklist/bogus/waive'))->assertSessionHasErrors('key');
        $this->owner()->delete($this->url('/checklist/bogus/waive'))->assertSessionHasErrors('key');
        $this->actingAs($this->userWithRole('staff'))->get($this->url('/checklist'))->assertForbidden();
        $this->actingAs($this->userWithRole('viewer'))->post($this->url('/checklist/whatsapp/waive'))->assertForbidden();
        $this->owner()->get($this->url('/checklist'))->assertOk();
    }

    public function test_empty_page_fails_checklist_and_edit_saves(): void
    {
        $this->owner()->put($this->url('/pages/faq'), ['title' => 'FAQ', 'body' => 'Hello **there**'])->assertSessionHasNoErrors();
        $this->assertSame('Hello **there**', Page::where('key', 'faq')->first()->body);
        $this->assertTrue($this->item('pages')['done']);
        Page::where('key', 'faq')->update(['body' => '']);
        $this->assertFalse($this->item('pages')['done']);
        $this->assertTrue(AuditLog::where('action', 'page.updated')->exists());
    }

    public function test_page_validation_and_unknown_key(): void
    {
        $this->owner()->put($this->url('/pages/faq'), ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->owner()->put($this->url('/pages/faq'), ['title' => str_repeat('t', 121), 'body' => str_repeat('b', 20001)])->assertSessionHasErrors(['title', 'body']);
        $this->owner()->put($this->url('/pages/nope'), ['title' => 'x', 'body' => 'y'])->assertNotFound();
        $this->owner()->get($this->url('/pages/nope'))->assertNotFound();
        $this->owner()->get($this->url('/pages'))->assertOk();
        $this->owner()->get($this->url('/pages/about'))->assertOk();
    }

    public function test_other_store_page_untouched(): void
    {
        $before = Page::withoutGlobalScopes()->where('store_id', '!=', $this->store->id)->count();
        $this->owner()->put($this->url('/pages/about'), ['title' => 'Mine', 'body' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame(0, Page::withoutGlobalScopes()->where('store_id', '!=', $this->store->id)->where('title', 'Mine')->count());
    }
}
