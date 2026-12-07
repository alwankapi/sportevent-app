<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/client-ip', fn (Request $request): array => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
        ]);
    }

    public function test_forwarded_headers_are_ignored_when_no_proxy_is_trusted(): void
    {
        $this->bootWithTrustedProxies([]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->getJson('/_test/client-ip')
            ->assertExactJson(['ip' => '10.0.0.5', 'secure' => false]);
    }

    public function test_forwarded_headers_from_a_trusted_proxy_resolve_the_real_client(): void
    {
        $this->bootWithTrustedProxies(['10.0.0.0/8']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
            ->getJson('/_test/client-ip')
            ->assertExactJson(['ip' => '203.0.113.9', 'secure' => true]);
    }

    public function test_forwarded_headers_from_an_untrusted_address_are_ignored(): void
    {
        $this->bootWithTrustedProxies(['10.0.0.0/8']);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9'])
            ->getJson('/_test/client-ip')
            ->assertJsonPath('ip', '198.51.100.7');
    }

    /**
     * @param  list<string>  $proxies
     */
    private function bootWithTrustedProxies(array $proxies): void
    {
        config(['app.trusted_proxies' => $proxies]);

        (new AppServiceProvider($this->app))->boot();
    }
}
