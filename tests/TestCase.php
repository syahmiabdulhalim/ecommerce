<?php

namespace Tests;

use App\Demo\DemoStoreCloner;
use App\Models\Store;
use Database\Seeders\TemplateStoreSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RefreshesStoreRoutes;

abstract class TestCase extends BaseTestCase
{
    use RefreshesStoreRoutes;

    /** Switches to demo mode, seeds the template (small images) and returns a fresh clone. */
    protected function inDemoStore(?string $tag = null): Store
    {
        config(['store.mode' => 'demo']);
        $this->reloadRoutes();
        Storage::fake('public');
        app(TemplateStoreSeeder::class)->withImageSize(240)->run();
        $template = Store::where('ref_code', config('store.demo.template_ref'))->firstOrFail();

        return app(DemoStoreCloner::class)->clone($template, $tag)['store'];
    }
}
