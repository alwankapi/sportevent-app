<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Login')
            ->assertSee('type="email"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('Tampilkan password')
            ->assertSee('Sembunyikan password')
            ->assertDontSee('<footer', false);

        $this->get(route('public.home'))->assertOk()
            ->assertSee('<footer', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('internal.dashboard'));

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    #[DataProvider('intendedUrls')]
    public function test_registration_reader_lands_on_allowed_list_ignoring_intended_url(?string $intended): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $role = Role::create(['code' => 'registration_reader', 'name' => 'Registration reader', 'scope' => 'platform']);
        $role->permissions()->attach(Permission::where('code', 'registrations.view')->firstOrFail());
        $user->roles()->attach($role);

        $response = $this->withSession(['url.intended' => $intended])->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('internal.registration-submissions.index'));
        $this->get($response->headers->get('Location'))->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_event_admin_lands_on_assigned_events_without_global_access(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $assigned = Event::factory()->create(['name' => 'Assigned landing event']);
        $other = Event::factory()->create(['name' => 'Other private landing event']);
        EventUserAssignment::create([
            'user_id' => $user->id,
            'event_id' => $assigned->id,
            'role_id' => Role::where('code', 'event_admin')->firstOrFail()->id,
        ]);

        $response = $this->withSession(['url.intended' => '/admin'])->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('internal.masters.index', 'events'));
        $this->get($response->headers->get('Location'))->assertOk()
            ->assertSee($assigned->name)->assertDontSee($other->name);
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/masters/events/'.$other->id.'/edit')->assertNotFound();
        $this->get('/admin/masters/events/create')->assertForbidden();
    }

    #[DataProvider('intendedUrls')]
    public function test_admin_still_lands_on_dashboard_ignoring_intended_url(?string $intended): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $response = $this->withSession(['url.intended' => $intended])->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('internal.dashboard'));
        $this->get($response->headers->get('Location'))->assertOk();
    }

    public static function intendedUrls(): array
    {
        return [
            'direct login' => [null],
            'dashboard' => ['/admin'],
            'existing internal route' => ['/admin/masters/teams'],
            'external URL' => ['https://example.org/untrusted'],
        ];
    }

    public function test_inactive_users_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'status' => 'inactive',
        ]);

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_rate_limiting(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'test@example.com',
                'password' => 'wrong',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_shows_logout_confirmation_without_logging_user_out(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $response = $this->actingAs($user)->get(route('internal.dashboard'));

        $response->assertOk()
            ->assertSee('aria-controls="logout-dialog"', false)
            ->assertSee('<dialog id="logout-dialog"', false)
            ->assertSee('aria-labelledby="logout-title"', false)
            ->assertSee('aria-describedby="logout-description"', false)
            ->assertSee('Keluar dari akun?')
            ->assertSee('Batal')
            ->assertSee('Ya, keluar')
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_users_can_logout(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_session_regenerates_on_login(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'status' => 'active',
        ]);

        $this->get('/login');
        $oldSessionId = session()->getId();

        $this->post('/login', [
            'email' => 'test@example.com',
            'password' => 'password',
        ]);

        $this->assertNotEquals($oldSessionId, session()->getId());
    }

    public function test_inactive_authenticated_user_is_logged_out(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        $this->actingAs($user);

        $user->forceFill(['status' => 'inactive'])->save();

        $response = $this->get(route('internal.dashboard'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $response = $this->get(route('internal.dashboard'));

        $response->assertRedirect(route('login'));
    }

    public function test_login_validation_and_csrf_are_enforced(): void
    {
        $this->post('/login', ['email' => ['bad'], 'password' => 'x'])->assertSessionHasErrors('email');
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->app['env'] = 'production';
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'bad'])->assertStatus(419);
        $this->assertGuest();
    }

    public function test_logout_clears_session_and_rotates_csrf_token(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['private' => 'value', '_token' => 'old-token']);
        $this->post('/logout')->assertSessionMissing('private');
        $this->assertNotSame('old-token', session()->token());
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_no_public_registration_or_get_logout(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/logout')->assertStatus(405);
    }
}
