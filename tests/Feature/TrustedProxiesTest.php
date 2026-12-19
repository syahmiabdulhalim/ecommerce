<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        TrustProxies::flushState();
        parent::tearDown();
    }

    private function through(string $remote): string
    {
        $request = Request::create('/x', 'GET', server: [
            'REMOTE_ADDR' => $remote,
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
        ]);

        return app(TrustProxies::class)->handle($request, fn ($r) => response($r->ip().'|'.($r->isSecure() ? 'https' : 'http')))->getContent();
    }

    public function test_configured_proxy_is_trusted_for_ip_and_scheme(): void
    {
        config(['store.trusted_proxies' => '10.0.0.1, 10.0.0.2']);
        app()->getProvider(AppServiceProvider::class)->boot();

        $this->assertSame('203.0.113.9|https', $this->through('10.0.0.2'));
        $this->assertSame('198.51.100.7|http', $this->through('198.51.100.7'));
    }
}
