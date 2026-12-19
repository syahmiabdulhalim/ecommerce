<?php

namespace Tests\Feature\Admin;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminTestCase extends TestCase
{
    use RefreshDatabase;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->store = $this->inDemoStore();
    }

    protected function url(string $path = '', ?Store $store = null): string
    {
        return '/s/'.($store ?? $this->store)->ref_code.'/admin'.$path;
    }

    protected function userWithRole(string $role): User
    {
        return User::factory()->create(['store_id' => $this->store->id, 'role' => $role]);
    }
}
