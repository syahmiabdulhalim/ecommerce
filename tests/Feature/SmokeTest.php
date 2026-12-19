<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmokeTest extends TestCase
{
    public function test_app_boots_and_config_has_store_defaults(): void
    {
        $this->assertSame('client', config('store.mode'));
        $this->assertSame(24, config('store.demo.ttl_hours'));
        $this->get('/up')->assertOk();
    }
}
