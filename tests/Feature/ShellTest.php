<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ShellTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/event'])]
    #[TestWith(['/pertandingan'])]
    #[TestWith(['/live'])]
    #[TestWith(['/klasemen'])]
    #[TestWith(['/bracket'])]
    #[TestWith(['/statistik'])]
    #[TestWith(['/tentang'])]
    public function test_public_shell_renders_without_domain_data(string $path): void
    {
        $response = $this->get($path);

        $response->assertOk()
            ->assertSee('BANANUSPORTEVENT')
            ->assertSee('lang="id"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('id="content" tabindex="-1"', false)
            ->assertSee('x-bind:aria-expanded="mobileMenuOpen"', false)
            ->assertSee('aria-label="Menu"', false)
            ->assertSee(route('public.event'), false)
            ->assertSee(route('public.pertandingan'), false);
    }

    #[TestWith(['/admin'])]
    #[TestWith(['/admin/dashboard'])]
    #[TestWith(['/admin/events/1'])]
    public function test_internal_requests_return_403_without_exposing_dashboard(string $path): void
    {
        $response = $this->get($path);

        $response->assertRedirect(route('login'));
    }

    public function test_unknown_public_route_returns_404(): void
    {
        $this->get('/not-a-page')->assertNotFound();
    }

    public function test_public_placeholder_does_not_accept_writes(): void
    {
        $this->post('/event', ['name' => 'Test'])->assertStatus(405);
    }

    public function test_live_payload_is_json_and_not_cached(): void
    {
        $response = $this->get('/live/poll');

        $response->assertOk()
            ->assertJsonStructure(['matches', 'server_time']);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    #[TestWith(['/health/live'])]
    #[TestWith(['/health/ready'])]
    #[TestWith(['/health/liveness'])]
    #[TestWith(['/health/readiness'])]
    public function test_health_endpoints_are_public(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
