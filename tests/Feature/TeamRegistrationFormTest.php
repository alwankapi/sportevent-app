<?php

namespace Tests\Feature;

use App\Livewire\Public\TeamRegistrationForm;
use App\Models\Competition;
use App\Models\Player;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamRegistrationSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TeamRegistrationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
        Storage::fake('local');
    }

    private function openCompetition(): Competition
    {
        return Competition::factory()->registrationOpen()->create();
    }

    private function fillValid($component, string $phone = '081234567890')
    {
        return $component
            ->set('team_name', 'Tim Contoh')
            ->set('organization_name', 'Klub Contoh')
            ->set('city', 'Bandung')
            ->set('contact_name', 'Budi Santoso')
            ->set('contact_phone', $phone)
            ->set('contact_email', 'budi@example.test')
            ->set('players', [
                ['full_name' => 'Andi Pratama', 'jersey_number' => 7, 'position' => 'Kiper', 'nik' => '0123456789012345'],
            ])
            ->set('players.0.photo', UploadedFile::fake()->image('photo.png'))
            ->set('players.0.ktp', UploadedFile::fake()->image('ktp.png'))
            ->set('consent', true);
    }

    #[TestWith(['1', true])]
    #[TestWith(['0', false])]
    public function test_player_status_is_saved(string $value, bool $expected): void
    {
        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]);
        $component->assertSet('players.0.is_starter', true)->assertSee('Status pemain');
        $this->fillValid($component)->set('players.0.is_starter', $value)
            ->call('submit')->assertHasNoErrors()->assertSet('submitted', true);

        $this->assertSame($expected, TeamRegistrationSubmission::firstOrFail()->players()->firstOrFail()->is_starter);
    }

    public function test_player_status_rejects_non_boolean_input(): void
    {
        $this->fillValid(Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]))
            ->set('players.0.is_starter', 'reserve')->call('submit')
            ->assertHasErrors(['players.0.is_starter' => 'boolean']);

        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_closed_competition_renders_empty_state_and_cannot_submit(): void
    {
        $competition = Competition::factory()->create(['status' => 'draft']);

        $this->get(route('public.registrations.create', $competition))
            ->assertOk()
            ->assertSee('Pendaftaran sedang tidak dibuka');

        $this->fillValid(Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]))
            ->call('submit')
            ->assertHasErrors('form');

        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_requires_fields_and_consent(): void
    {
        Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()])
            ->call('submit')
            ->assertHasErrors([
                'team_name',
                'contact_name',
                'contact_phone',
                'players.0.full_name',
                'players.0.jersey_number',
                'players.0.position',
                'players.0.nik',
                'players.0.photo',
                'players.0.ktp',
                'consent',
            ]);
    }

    public function test_rejects_invalid_phone_duplicate_jersey_and_invalid_position(): void
    {
        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]);

        $this->fillValid($component, '12345')
            ->set('players', [
                ['full_name' => 'Pemain A', 'jersey_number' => 7, 'position' => 'Kiper'],
                ['full_name' => 'Pemain B', 'jersey_number' => 7, 'position' => 'Posisi Palsu'],
            ])
            ->call('submit')
            ->assertHasErrors([
                'contact_phone',
                'players.0.jersey_number',
                'players.1.jersey_number',
                'players.1.position',
            ]);
    }

    public function test_positions_follow_competition_sport_code(): void
    {
        $futsal = Sport::factory()->create([
            'code' => 'futsal',
            'name' => 'Futsal',
            'scoring_model' => 'goal_based',
        ]);
        $competition = Competition::factory()->registrationOpen()->create(['sport_id' => $futsal->id]);

        Livewire::test(TeamRegistrationForm::class, ['competition' => $competition])
            ->assertSee('Anchor')
            ->assertSee('Pivot');
    }

    public function test_creates_pending_submission_with_logo_without_touching_master_data(): void
    {
        Storage::fake('local');
        $competition = $this->openCompetition();
        $logo = UploadedFile::fake()->image('logo.png', 128, 128);

        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]);
        $this->fillValid($component)
            ->set('team_logo', $logo)
            ->call('submit')
            ->assertSet('submitted', true)
            ->assertHasNoErrors();

        $submission = TeamRegistrationSubmission::firstOrFail();
        $this->assertSame('pending', $submission->status);
        $this->assertStringStartsWith('REG-', (string) $submission->reference_code);
        $this->assertSame('+6281234567890', $submission->contact_phone);
        $this->assertSame('budi@example.test', $submission->contact_email);
        $this->assertNotNull($submission->ip_hash);
        $this->assertNotNull($submission->logo_path);
        Storage::disk('local')->assertExists($submission->logo_path);
        $this->assertCount(1, $submission->players);
        $this->assertSame('Andi Pratama', $submission->players->first()->full_name);
        $this->assertTrue($submission->players->first()->is_starter);
        $this->assertSame('7', $submission->players->first()->jersey_number);
        $player = $submission->players->first();
        $this->assertSame('0123456789012345', $player->nik);
        $this->assertNotSame($player->nik, $player->getRawOriginal('nik'));
        Storage::disk('local')->assertExists([$player->photo_path, $player->ktp_path]);
        foreach (['nik', 'photo_path', 'ktp_path'] as $field) {
            $this->assertArrayNotHasKey($field, $player->toArray());
        }
        $this->assertSame(0, Team::count());
        $this->assertSame(0, Player::count());

        $serialized = $submission->toArray();
        $this->assertArrayNotHasKey('contact_phone', $serialized);
        $this->assertArrayNotHasKey('contact_name', $serialized);
        $this->assertArrayNotHasKey('contact_email', $serialized);
        $this->assertArrayNotHasKey('ip_hash', $serialized);

        $component->assertSet('contact_name', '')
            ->assertSet('contact_phone', '')
            ->assertSet('contact_email', '')
            ->assertSet('players', []);
    }

    public function test_double_submit_with_same_key_creates_one_submission(): void
    {
        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]);
        $this->fillValid($component)->call('submit')->assertSet('submitted', true);

        $component->set('submitted', false)->call('submit')->assertSet('submitted', true);

        $this->assertDatabaseCount('team_registration_submissions', 1);
    }

    public function test_honeypot_saves_nothing(): void
    {
        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]);
        $this->fillValid($component)
            ->set('website', 'spam.example')
            ->call('submit')
            ->assertSet('submitted', true);

        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_rate_limit_per_ip(): void
    {
        $this->freezeTime();
        $competition = $this->openCompetition();

        for ($i = 0; $i < 5; $i++) {
            $this->fillValid(
                Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
                '08123456789'.$i,
            )->call('submit')->assertHasNoErrors();
        }

        $this->fillValid(
            Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
            '081234567899',
        )->call('submit')->assertHasErrors('form')->assertSet('retryAfter', 60);

        $this->assertDatabaseCount('team_registration_submissions', 5);

        $this->travel(60)->seconds();

        $this->fillValid(
            Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
            '081234567899',
        )->call('submit')->assertHasNoErrors()->assertSet('submitted', true);

        $this->assertDatabaseCount('team_registration_submissions', 6);
    }

    public function test_rate_limit_per_phone(): void
    {
        $this->freezeTime();
        $competition = $this->openCompetition();

        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.($i + 1)]);
            $this->fillValid(
                Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
                '081234567890',
            )->call('submit')->assertHasNoErrors();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99']);
        $this->fillValid(
            Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
            '081234567890',
        )->call('submit')->assertHasErrors('form')->assertSet('retryAfter', 60);

        $this->assertDatabaseCount('team_registration_submissions', 3);

        $this->travel(60)->seconds();

        $this->fillValid(
            Livewire::test(TeamRegistrationForm::class, ['competition' => $competition]),
            '081234567890',
        )->call('submit')->assertHasNoErrors()->assertSet('submitted', true);

        $this->assertDatabaseCount('team_registration_submissions', 4);
    }

    public function test_rejects_invalid_player_identity_and_uploads(): void
    {
        $component = Livewire::test(TeamRegistrationForm::class, ['competition' => $this->openCompetition()]);
        $this->fillValid($component)
            ->set('players.0.nik', '123456789012345x')
            ->set('players.0.photo', UploadedFile::fake()->image('photo.png')->size(2049))
            ->set('players.0.ktp', UploadedFile::fake()->createWithContent('ktp.png', 'not an image'))
            ->call('submit')
            ->assertHasErrors(['players.0.nik', 'players.0.photo', 'players.0.ktp'])
            ->assertSee('NIK harus terdiri dari 16 digit angka.');
        $this->assertDatabaseCount('team_registration_submissions', 0);
    }

    public function test_privacy_page_is_accessible(): void
    {
        $this->get(route('public.privacy'))
            ->assertOk()
            ->assertSee('Pemberitahuan Privasi')
            ->assertSee(config('registration.privacy_policy_version'));
    }
}
