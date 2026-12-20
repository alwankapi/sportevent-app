<?php

namespace Tests\Feature;

use App\Livewire\Public\TeamRegistrationForm;
use App\Models\Competition;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamRegistrationSubmission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class Phase5RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function competition(string $status = 'registration_open'): Competition
    {
        $sport = Sport::factory()->create(['is_active' => true]);
        $event = Event::factory()->create(['status' => 'published', 'published_at' => now()]);

        return Competition::create([
            'event_id' => $event->id,
            'sport_id' => $sport->id,
            'name' => 'Liga Uji',
            'slug' => 'liga-uji',
            'format' => 'group_stage',
            'status' => $status,
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDay(),
        ]);
    }

    private function payload(string $idempotencyKey): array
    {
        return [
            'idempotency_key' => $idempotencyKey,
            'team_name' => 'Tim Harapan',
            'organization_name' => 'Sekolah Harapan',
            'city' => 'Bandung',
            'contact_name' => 'Andi Wijaya',
            'contact_phone' => '+628123456789',
            'contact_email' => 'andi@example.test',
            'privacy_notice_version' => 'privacy-2026-11',
            'privacy_accepted' => '1',
            'players' => [
                ['full_name' => 'Raka Pratama', 'jersey_number' => '10', 'position' => 'Forward', 'nik' => '0123456789012345', 'photo' => UploadedFile::fake()->image('photo.png'), 'ktp' => UploadedFile::fake()->image('ktp.png')],
                ['full_name' => 'Bima Saputra', 'jersey_number' => '11', 'position' => 'Midfielder', 'nik' => '0123456789012346', 'photo' => UploadedFile::fake()->image('photo.png'), 'ktp' => UploadedFile::fake()->image('ktp.png')],
            ],
        ];
    }

    public function test_player_documents_require_permission_and_belong_to_submission(): void
    {
        Storage::fake('local');
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()))
            ->assertSessionHasNoErrors();
        $submission = TeamRegistrationSubmission::firstOrFail();
        $player = $submission->players()->firstOrFail();
        $url = route('internal.registration-submissions.players.document', [$submission, $player, 'ktp']);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->actingAs($admin)->get($url)->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $other = $submission->replicate(['idempotency_key']);
        $other->idempotency_key = (string) Str::uuid();
        $other->save();
        $this->get(route('internal.registration-submissions.players.document', [$other, $player, 'ktp']))->assertNotFound();
        $this->get(route('internal.registration-submissions.players.document', [$submission, $player, 'photo']))->assertOk();
        $photoUrl = route('internal.registration-submissions.players.document', [$submission, $player, 'photo']);
        $this->get(route('internal.registration-submissions.show', $submission))->assertOk()
            ->assertSee($player->nik)
            ->assertSee('src="'.$photoUrl.'"', false)
            ->assertSee('alt="Pas foto '.e($player->full_name).'"', false)
            ->assertSee('Periksa KTP')
            ->assertSee('<dialog id="player-document-dialog"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('data-document-url="'.$photoUrl.'"', false)
            ->assertSee('data-document-url="'.$url.'"', false)
            ->assertSee('Coba lagi')
            ->assertDontSee('target="_blank"', false);

        $submission->players()->update(['photo_path' => null, 'ktp_path' => null, 'nik' => null]);
        $this->get(route('internal.registration-submissions.show', $submission))->assertOk()
            ->assertSee('Pas foto belum tersedia')
            ->assertSee('Foto KTP belum tersedia')
            ->assertDontSee('src="'.$photoUrl.'"', false);
    }

    public function test_player_identity_is_required_and_invalid_nik_is_not_flashed(): void
    {
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['players'][0]['nik'] = '123';
        unset($payload['players'][0]['photo'], $payload['players'][0]['ktp']);
        $this->post(route('public.registrations.store', $competition), $payload)
            ->assertSessionHasErrors(['players.0.nik', 'players.0.photo', 'players.0.ktp']);
        $this->assertNull(session('_old_input.players'));
        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_open_competition_renders_public_registration_form_and_title(): void
    {
        $this->freezeTime();
        $competition = $this->competition();

        $this->get(route('public.registrations.create', $competition))
            ->assertOk()
            ->assertSeeLivewire(TeamRegistrationForm::class)
            ->assertSee('<title>Daftarkan Tim · '.$competition->name.' | BANANUSPORTEVENT</title>', false)
            ->assertSee($competition->name)
            ->assertSee('Pendaftaran tim')
            ->assertSee('wire:submit="submit"', false)
            ->assertSee('name="team_name"', false)
            ->assertSee('+ Tambah pemain', false)
            ->assertSee('wire:model.blur="players.0.full_name"', false)
            ->assertSee('wire:model.blur="players.0.jersey_number"', false)
            ->assertSee('wire:model.blur="players.0.position"', false);
    }

    public function test_logo_stays_private_until_approval_and_retries_create_no_extra_file(): void
    {
        Storage::fake('local');
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['team_logo'] = UploadedFile::fake()->image('logo.png', 128, 128);
        $url = route('public.registrations.store', $competition);

        $this->post($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
        $submission = TeamRegistrationSubmission::firstOrFail();
        Storage::disk('local')->assertExists($submission->logo_path);
        $this->assertDatabaseCount('teams', 0);
        $logoUrl = route('internal.registration-submissions.logo', $submission);
        $this->get($logoUrl)->assertRedirect(route('login'));
        $this->post($url, $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertCount(5, Storage::disk('local')->allFiles());
        $payload['team_logo'] = UploadedFile::fake()->image('different.png', 64, 64);
        $this->post($url, $payload)->assertStatus(409);
        $this->assertCount(5, Storage::disk('local')->allFiles());

        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->actingAs($admin)->get($logoUrl)->assertOk()
            ->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('internal.registration-submissions.show', $submission))->assertOk()->assertSee($logoUrl);
        $this->post(route('internal.registration-submissions.approve', $submission), [
            'review_reason' => 'Logo dan data tim sudah diverifikasi.',
        ])->assertRedirect();
        $participant = $submission->fresh()->approvedTeamCompetition;
        $this->assertSame($submission->logo_path, $participant->team->logo_path);
        $publicLogo = route('public.teams.logo', $participant);
        $this->get($publicLogo)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('public.teams.show', $participant))->assertOk()->assertSee($publicLogo);
        $competition->event->update(['status' => 'draft']);
        $this->get($publicLogo)->assertNotFound();
    }

    #[TestWith(['svg'])]
    #[TestWith(['text'])]
    #[TestWith(['size'])]
    #[TestWith(['dimensions'])]
    public function test_invalid_logo_is_rejected_without_storing_submission_or_file(string $kind): void
    {
        Storage::fake('local');
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['team_logo'] = match ($kind) {
            'svg' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'text' => UploadedFile::fake()->createWithContent('logo.png', 'not an image'),
            'size' => UploadedFile::fake()->image('logo.png')->size(2049),
            'dimensions' => UploadedFile::fake()->image('logo.png', 4097, 1),
        };

        $this->post(route('public.registrations.store', $competition), $payload)
            ->assertRedirect()->assertSessionHasErrors('team_logo');
        $this->assertDatabaseCount('team_registration_submissions', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_closed_competition_rejects_public_registration(): void
    {
        $competition = $this->competition('draft');

        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()))
            ->assertNotFound();

        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_public_submission_is_pending_and_same_idempotency_retry_is_safe(): void
    {
        $competition = $this->competition();
        $key = (string) Str::uuid();

        $this->post(route('public.registrations.store', $competition), $this->payload($key))
            ->assertRedirect()
            ->assertSessionHas('registration_receipt');

        $submission = TeamRegistrationSubmission::firstOrFail();
        $this->assertSame('pending', $submission->status);
        $this->assertDatabaseCount('team_registration_submissions', 1);
        $this->assertDatabaseCount('submission_players', 2);

        $this->post(route('public.registrations.store', $competition), $this->payload($key))
            ->assertRedirect()
            ->assertSessionHas('registration_receipt');

        $this->assertDatabaseCount('team_registration_submissions', 1);
        $this->assertDatabaseCount('submission_players', 2);
    }

    public function test_player_status_is_preserved_on_approval_and_missing_status_defaults_to_starter(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['players'][1]['is_starter'] = '0';

        $this->post(route('public.registrations.store', $competition), $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $submission = TeamRegistrationSubmission::firstOrFail();
        $this->assertTrue($submission->players[0]->is_starter);
        $this->assertFalse($submission->players[1]->is_starter);
        $this->actingAs($admin)->post(route('internal.registration-submissions.approve', $submission))
            ->assertRedirect()->assertSessionHasNoErrors();

        foreach ($submission->players as $player) {
            $this->assertSame($player->is_starter, $player->fresh()->approvedRoster->is_starter);
        }
    }

    public function test_player_status_rejects_non_boolean_input(): void
    {
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['players'][0]['is_starter'] = 'reserve';

        $this->post(route('public.registrations.store', $competition), $payload)
            ->assertRedirect()->assertSessionHasErrors('players.0.is_starter');
        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_super_admin_can_approve_submission_atomically(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();

        $this->actingAs($admin)->post(route('internal.registration-submissions.approve', $submission), [
            'review_reason' => 'Data tim dan roster telah diverifikasi.',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame('approved', $submission->status);
        $this->assertDatabaseCount('teams', 1);
        $this->assertDatabaseHas('teams', ['manager_name' => 'Andi Wijaya']);
        $this->assertDatabaseCount('players', 2);
        $this->assertDatabaseCount('team_competitions', 1);
        $this->assertDatabaseCount('competition_rosters', 2);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $submission->id, 'action' => 'team_registration_submissions.approved']);
    }

    public function test_approval_updates_existing_team_manager_from_contact_without_changing_private_contacts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $team = Team::factory()->create([
            'name' => $payload['team_name'],
            'manager_name' => 'Manajer Lama',
            'contact_email' => 'private@example.test',
            'contact_phone' => '081234567890',
        ]);
        $this->post(route('public.registrations.store', $competition), $payload)->assertRedirect();
        $submission = TeamRegistrationSubmission::firstOrFail();
        $this->assertSame('Manajer Lama', $team->fresh()->manager_name);

        $this->actingAs($admin)->post(route('internal.registration-submissions.approve', $submission))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('teams', 1);
        $this->assertSame($team->id, $submission->fresh()->approvedTeamCompetition->team_id);
        $this->assertDatabaseHas('teams', [
            'id' => $team->id,
            'manager_name' => 'Andi Wijaya',
            'contact_email' => 'private@example.test',
            'contact_phone' => '081234567890',
        ]);
    }

    public function test_rejected_submission_creates_no_team_or_roster_and_cannot_be_approved_again(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());

        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();

        $this->actingAs($admin)->post(route('internal.registration-submissions.reject', $submission), [
            'review_reason' => 'Dokumen dan kontak tidak dapat diverifikasi.',
        ])->assertRedirect();

        $submission->refresh();
        $this->assertSame('rejected', $submission->status);
        $this->assertDatabaseCount('teams', 0);
        $this->assertDatabaseCount('players', 0);
        $this->assertDatabaseCount('team_competitions', 0);
        $this->assertDatabaseCount('competition_rosters', 0);

        $this->actingAs($admin)->post(route('internal.registration-submissions.approve', $submission), [
            'review_reason' => 'Percobaan keputusan kedua.',
        ])->assertStatus(422);
    }

    public function test_admin_views_escape_submission_data_and_hide_internal_fields(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['team_name'] = '<script>alert("team")</script>';
        $payload['players'][0]['full_name'] = '<script>alert("player")</script>';
        $this->post(route('public.registrations.store', $competition), $payload)->assertRedirect();
        $submission = TeamRegistrationSubmission::firstOrFail();

        $this->actingAs($admin)->get(route('internal.registration-submissions.index'))
            ->assertOk()->assertViewIs('admin.registrations.index')
            ->assertSee($payload['team_name'])->assertDontSee($payload['team_name'], false)
            ->assertSee($competition->event->name)->assertSee($competition->name)
            ->assertSee(route('internal.registration-submissions.show', $submission))
            ->assertDontSee($submission->contact_email)->assertDontSee($submission->idempotency_key)
            ->assertDontSee($submission->request_hash);

        $detail = $this->get(route('internal.registration-submissions.show', $submission))
            ->assertOk()->assertViewIs('admin.registrations.show')
            ->assertSee($payload['team_name'])->assertDontSee($payload['team_name'], false)
            ->assertSee($payload['players'][0]['full_name'])->assertDontSee($payload['players'][0]['full_name'], false)
            ->assertSee('Menunggu tinjauan')->assertSee($payload['contact_name'])
            ->assertSee($payload['contact_phone'])->assertSee($payload['contact_email'])
            ->assertSee($payload['organization_name'])->assertSee($payload['city'])
            ->assertSee('name="_token"', false)->assertSee('name="review_reason"', false)
            ->assertSee('minlength="3"', false)->assertSee('maxlength="2000"', false)
            ->assertDontSee($submission->idempotency_key)->assertDontSee($submission->request_hash);
        foreach (['approve', 'reject'] as $action) {
            $detail->assertSee(route('internal.registration-submissions.'.$action, $submission));
        }

        $reason = '<script>alert("reason")</script>';
        $this->post(route('internal.registration-submissions.reject', $submission), ['review_reason' => $reason])->assertRedirect();
        $detail = $this->get(route('internal.registration-submissions.show', $submission))
            ->assertOk()->assertSee('Ditolak')->assertSee($reason)->assertDontSee($reason, false)
            ->assertDontSee('name="review_reason"', false);
        foreach (['approve', 'reject'] as $action) {
            $detail->assertDontSee(route('internal.registration-submissions.'.$action, $submission));
        }
    }

    public function test_admin_list_handles_empty_state_and_pagination(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $this->actingAs($admin)->get(route('internal.registration-submissions.index'))
            ->assertOk()->assertSee('Belum ada pengajuan pendaftaran');
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()))->assertRedirect();
        $submission = TeamRegistrationSubmission::firstOrFail();
        foreach (range(1, 25) as $number) {
            $copy = $submission->replicate();
            $copy->fill(['idempotency_key' => (string) Str::uuid(), 'team_name' => 'Tim '.$number, 'submitted_at' => now()->addSeconds($number)])->save();
        }
        $this->get(route('internal.registration-submissions.index'))
            ->assertOk()->assertViewHas('submissions', fn ($rows) => $rows->total() === 26 && $rows->count() === 25)
            ->assertSee('?page=2', false)->assertDontSee($submission->team_name);
        $this->get(route('internal.registration-submissions.index', ['page' => 2]))
            ->assertOk()->assertSee($submission->team_name);
    }

    public function test_registration_filters_show_scoped_counts_and_keep_the_search_on_the_next_page(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = $this->competition();
        $second = $competition->replicate();
        $second->fill(['name' => 'Liga Junior', 'slug' => 'liga-junior'])->save();
        $other = $this->competition();
        $other->update(['name' => 'Liga luar event']);
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()))->assertSessionHasNoErrors();
        $submission = TeamRegistrationSubmission::firstOrFail();
        foreach ([
            [$competition, 'Bintang', 'pending'],
            [$competition, 'Harapan Senior', 'approved'],
            [$competition, 'Harapan Putri', 'rejected'],
            [$second, 'Harapan Junior', 'pending'],
            [$other, 'Harapan Barat', 'pending'],
        ] as [$league, $name, $status]) {
            $submission->replicate()->fill([
                'competition_id' => $league->id, 'team_name' => $name, 'status' => $status, 'idempotency_key' => (string) Str::uuid(),
            ])->save();
        }

        $index = 'internal.registration-submissions.index';
        $this->actingAs($admin)->withSession(['admin_active_event_id' => $competition->event_id])->get(route($index))
            ->assertOk()->assertSee($second->name)->assertDontSee($other->name)->assertDontSee('Harapan Barat')
            ->assertViewHas('counts', fn ($counts) => $counts->sum() === 5);

        $filters = ['q' => 'harap', 'competition_id' => $competition->id, 'status' => 'pending'];
        $this->get(route($index, $filters))->assertOk()->assertSee('Tim Harapan')->assertSee('2 pemain')
            ->assertDontSee('Harapan Junior')->assertDontSee('Bintang')->assertDontSee('Harapan Senior')->assertDontSee('Harapan Putri')
            ->assertViewHas('counts', fn ($counts) => $counts->get('pending') === 1 && $counts->get('approved') === 1 && $counts->get('rejected') === 1);
        $this->get(route($index, ['competition_id' => $other->id]))->assertOk()
            ->assertSee('Tidak ada pengajuan yang cocok')->assertDontSee($other->name);

        foreach (range(1, 25) as $number) {
            $submission->replicate()->fill(['team_name' => 'Harapan '.$number, 'idempotency_key' => (string) Str::uuid()])->save();
        }
        $this->get(route($index, $filters))->assertSee(route($index, $filters + ['page' => 2]));
        $this->get(route($index, ['status' => 'invalid', 'q' => ['x'], 'competition_id' => -1]))
            ->assertSessionHasErrors(['q', 'competition_id', 'status']);
    }

    public function test_guests_and_users_without_registration_permission_cannot_access_submissions(): void
    {
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();
        foreach (['index', 'show', 'approve', 'reject'] as $action) {
            $url = route('internal.registration-submissions.'.$action, $action === 'index' ? [] : $submission);
            $this->{$action === 'approve' || $action === 'reject' ? 'post' : 'get'}($url)->assertRedirect(route('login'));
        }
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $role = Role::create(['code' => 'master_reader', 'name' => 'Master reader', 'scope' => 'platform']);
        $role->permissions()->attach(Permission::whereIn('code', ['teams.view', 'competitions.view'])->pluck('id'));
        $user->roles()->attach($role);
        $this->actingAs($user);
        foreach (['index', 'show', 'approve', 'reject'] as $action) {
            $url = route('internal.registration-submissions.'.$action, $action === 'index' ? [] : $submission);
            $this->{$action === 'approve' || $action === 'reject' ? 'post' : 'get'}($url)->assertForbidden();
        }
    }

    public function test_event_registration_access_respects_scope_permission_and_assignment_dates(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();
        $user = User::factory()->create();
        $role = Role::where('code', 'event_admin')->firstOrFail();
        $assignment = EventUserAssignment::create([
            'event_id' => $competition->event_id, 'user_id' => $user->id, 'role_id' => $role->id,
            'assigned_by' => $user->id, 'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
        ]);
        $this->actingAs($user)->get(route('internal.registration-submissions.index'))
            ->assertOk()->assertSee($submission->team_name);
        $this->get(route('internal.registration-submissions.show', $submission))
            ->assertOk()->assertSee('name="review_reason"', false);

        foreach ([
            ['status' => 'inactive'],
            ['starts_at' => now()->addDay()],
            ['ends_at' => now()],
            ['event_id' => Event::factory()->create()->id],
            ['role_id' => Role::where('code', 'match_operator')->firstOrFail()->id],
        ] as $invalid) {
            $assignment->update(array_merge([
                'event_id' => $competition->event_id, 'role_id' => $role->id, 'status' => 'active',
                'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(),
            ], $invalid));
            if (isset($invalid['event_id'])) {
                $this->get(route('internal.registration-submissions.index'))->assertOk()->assertDontSee($submission->team_name);
            } else {
                $this->get(route('internal.registration-submissions.index'))->assertForbidden();
            }
            $this->get(route('internal.registration-submissions.show', $submission))->assertForbidden();
            foreach (['approve', 'reject'] as $action) {
                $this->post(route('internal.registration-submissions.'.$action, $submission), ['review_reason' => 'Tidak berwenang.'])->assertForbidden();
            }
        }
        $assignment->update(['event_id' => $competition->event_id, 'role_id' => $role->id]);
        $otherCompetition = $competition->replicate();
        $otherCompetition->fill(['event_id' => Event::factory()->create()->id, 'slug' => 'liga-lain'])->save();
        $other = $submission->replicate();
        $other->fill(['competition_id' => $otherCompetition->id, 'idempotency_key' => (string) Str::uuid(), 'team_name' => 'Tim event lain'])->save();
        $this->get(route('internal.registration-submissions.index'))->assertOk()->assertDontSee($other->team_name);
        $this->post(route('internal.registration-submissions.reject', $submission), ['review_reason' => 'Ditinjau admin event.'])->assertRedirect();
        $this->assertSame('rejected', $submission->fresh()->status);
    }

    public function test_read_only_registration_user_cannot_review_and_reason_validation_is_preserved(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();
        $user = User::factory()->create();
        $role = Role::create(['code' => 'registration_reader', 'name' => 'Registration reader', 'scope' => 'platform']);
        $role->permissions()->attach(Permission::where('code', 'registrations.view')->firstOrFail());
        $user->roles()->attach($role);
        $this->actingAs($user)->get(route('internal.registration-submissions.index'))->assertOk();
        $this->get(route('internal.registration-submissions.show', $submission))->assertOk()->assertDontSee('name="review_reason"', false);
        foreach (['approve', 'reject'] as $action) {
            $this->post(route('internal.registration-submissions.'.$action, $submission), ['review_reason' => 'Tidak boleh.'])->assertForbidden();
        }
        $user->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        foreach (['ab', str_repeat('a', 2001)] as $reason) {
            $this->from(route('internal.registration-submissions.show', $submission))
                ->post(route('internal.registration-submissions.approve', $submission), ['review_reason' => $reason])
                ->assertRedirect()->assertSessionHasErrors('review_reason');
        }
        foreach (['', 'ab', str_repeat('a', 2001)] as $reason) {
            $this->from(route('internal.registration-submissions.show', $submission))
                ->post(route('internal.registration-submissions.reject', $submission), ['review_reason' => $reason])
                ->assertRedirect()->assertSessionHasErrors('review_reason');
        }
        $this->assertSame('pending', $submission->fresh()->status);

        // Approval succeeds even when review_reason is omitted
        $this->from(route('internal.registration-submissions.show', $submission))
            ->post(route('internal.registration-submissions.approve', $submission), ['review_reason' => ''])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('approved', $submission->fresh()->status);
        $this->assertNull($submission->fresh()->review_reason);
    }

    public function test_review_validation_errors_render_after_redirect(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = $this->competition();
        $this->post(route('public.registrations.store', $competition), $this->payload((string) Str::uuid()));
        $submission = TeamRegistrationSubmission::firstOrFail();

        $response = $this->actingAs($admin)->from(route('internal.registration-submissions.show', $submission))
            ->post(route('internal.registration-submissions.reject', $submission), ['review_reason' => ''])
            ->assertRedirect()->assertSessionHasErrors('review_reason');
        $message = session('errors')->first('review_reason');
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->followRedirects($response)
            ->assertOk()->assertSee('aria-invalid="true"', false)->assertSee($message);
        $this->assertSame('pending', $submission->fresh()->status);
    }

    public function test_duplicate_player_jersey_numbers_are_rejected(): void
    {
        $competition = $this->competition();
        $payload = $this->payload((string) Str::uuid());
        $payload['players'][1]['jersey_number'] = $payload['players'][0]['jersey_number'];

        $this->post(route('public.registrations.store', $competition), $payload)
            ->assertRedirect()
            ->assertSessionHasErrors('players.1.jersey_number');

        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_registration_validation_errors_are_rendered_accessibly(): void
    {
        $competition = $this->competition();

        $response = $this->from(route('public.registrations.create', $competition))
            ->post(route('public.registrations.store', $competition), [
                'idempotency_key' => (string) Str::uuid(),
                'team_name' => 'Tim Lama',
                'contact_name' => 'Andi Lama',
                'contact_phone' => '08123456789',
                'privacy_notice_version' => 'privacy-2026-11',
                'privacy_accepted' => '0',
                'players' => [],
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(['privacy_accepted', 'players']);

        $this->withCookie(config('session.cookie'), session()->getId());
        $response = $this->followRedirects($response);

        $response->assertOk()
            ->assertSee('Periksa 2 isian berikut:', false)
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('Tim Lama')
            ->assertSee('Andi Lama');
    }
}
