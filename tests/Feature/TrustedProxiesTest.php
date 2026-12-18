<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://localhost']);

        Route::get('/_test/client-ip', fn (Request $request): array => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);
    }

    protected function tearDown(): void
    {
        TrustProxies::flushState();
        URL::forceScheme(null);

        parent::tearDown();
    }

    public function test_forwarded_headers_are_ignored_when_no_proxy_is_trusted(): void
    {
        $this->bootWithTrustedProxies([]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->getJson('http://localhost/_test/client-ip')
            ->assertExactJson(['ip' => '10.0.0.5', 'secure' => false]);
    }

    public function test_forwarded_headers_from_a_trusted_proxy_resolve_the_real_client(): void
    {
        $this->bootWithTrustedProxies(['10.0.0.0/8']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->getJson('http://localhost/_test/client-ip')
            ->assertExactJson(['ip' => '203.0.113.9', 'secure' => true]);
    }

    public function test_forwarded_headers_from_an_untrusted_address_are_ignored(): void
    {
        $this->bootWithTrustedProxies(['10.0.0.0/8']);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->getJson('http://localhost/_test/client-ip')
            ->assertExactJson(['ip' => '198.51.100.7', 'secure' => false]);
    }

    public function test_local_tunnel_loopback_proxy_is_trusted_when_configured(): void
    {
        $this->bootWithTrustedProxies(['127.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.25', 'X-Forwarded-Proto' => 'https'])
            ->getJson('http://localhost/_test/client-ip')
            ->assertExactJson(['ip' => '203.0.113.25', 'secure' => true]);
    }

    public function test_production_environment_forces_https_url_scheme_without_trusting_arbitrary_headers(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->bootWithTrustedProxies([]);

        $this->assertStringStartsWith('https://', url('/_test/client-ip'));
    }

    /**
     * @param  list<string>  $proxies
     */
    private function bootWithTrustedProxies(array $proxies): void
    {
        TrustProxies::flushState();
        URL::forceScheme(null);
        config(['app.trusted_proxies' => $proxies]);

        (new AppServiceProvider($this->app))->boot();
    }
}
