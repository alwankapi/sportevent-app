<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Event;
use App\Models\EventSetting;
use App\Models\MatchSummary;
use App\Models\Role;
use App\Models\User;
use App\Support\MatchSummaryLogos;
use App\Support\MatchSummaryPdfExporter;
use Database\Seeders\MatchSummaryPocSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MatchSummaryLogoTest extends TestCase
{
    use RefreshDatabase;

    private Event $event;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = User::factory()->create(['status' => 'active']);
        $this->admin->roles()->attach(Role::where('code', 'super_admin')->firstOrFail());
        $competition = Competition::factory()->create();
        $this->event = $competition->event;
    }

    public function test_left_and_right_previews_match_pdf_and_are_isolated_by_event(): void
    {
        Storage::fake('local');
        $this->seed(MatchSummaryPocSeeder::class);
        $summary = MatchSummary::sole();
        $event = $summary->match->competition->event;
        $left = UploadedFile::fake()->image('liga.png', 32, 32);
        $right = UploadedFile::fake()->image('sponsor.jpg', 120, 24);
        $leftUri = 'data:image/png;base64,'.base64_encode($left->get());
        $rightUri = 'data:image/jpeg;base64,'.base64_encode($right->get());

        $this->actingAs($this->admin)->post(route('internal.events.settings.update', $event), [
            'default_match_duration_minutes' => 90,
            'max_roster_size' => 18,
            'match_summary_league_logo' => $left,
            'match_summary_sponsor_logo' => $right,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->get(route('internal.events.settings.index', $event))->assertOk()
            ->assertSeeInOrder(['Logo kiri', $leftUri, 'Logo kanan', $rightUri], false);
        $html = app(MatchSummaryPdfExporter::class)->html($summary);
        $this->assertStringContainsString('class="league-logo" alt="Logo liga" src="'.$leftUri.'"', $html);
        $this->assertStringContainsString('class="sponsor-logo" alt="Logo sponsor" src="'.$rightUri.'"', $html);
        $this->get(route('internal.events.settings.index', $this->event))->assertOk()
            ->assertDontSee($leftUri, false)->assertDontSee($rightUri, false);
    }

    public function test_upload_league_logo_stores_and_persists(): void
    {
        Storage::fake('local');
        $file = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $upload = tmpfile();
        fwrite($upload, $file);
        $path = stream_get_meta_data($upload)['uri'];

        $response = $this->actingAs($this->admin)
            ->post(route('internal.events.settings.update', $this->event), [
                'public_tagline' => 'Test',
                'registration_notice' => '',
                'default_match_duration_minutes' => 60,
                'max_roster_size' => 18,
                'match_summary_league_logo' => new UploadedFile($path, 'league.png', 'image/png', null, true),
            ]);

        $response->assertRedirect();
        $stored = EventSetting::where('event_id', $this->event->id)
            ->where('setting_key', 'match_summary_league_logo')
            ->firstOrFail()->setting_value;
        $this->assertStringStartsWith("event-{$this->event->id}/match-summary/", $stored);
        Storage::disk('local')->assertExists($stored);
        fclose($upload);
    }

    public function test_upload_rejects_non_image(): void
    {
        $upload = tmpfile();
        fwrite($upload, 'not an image');
        $path = stream_get_meta_data($upload)['uri'];

        $response = $this->actingAs($this->admin)
            ->post(route('internal.events.settings.update', $this->event), [
                'public_tagline' => 'Test',
                'registration_notice' => '',
                'default_match_duration_minutes' => 60,
                'max_roster_size' => 18,
                'match_summary_league_logo' => new UploadedFile($path, 'evil.txt', 'text/plain', null, true),
            ]);

        $response->assertSessionHasErrors('match_summary_league_logo');
        fclose($upload);
    }

    public function test_data_uri_falls_back_to_default_when_no_upload(): void
    {

        $uri = MatchSummaryLogos::dataUri($this->event, 'league');
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
    }

    public function test_data_uri_uses_uploaded_logo(): void
    {
        Storage::fake('local');
        $file = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('local')->put("event-{$this->event->id}/match-summary/test.png", $file);
        EventSetting::create([
            'event_id' => $this->event->id,
            'setting_key' => 'match_summary_league_logo',
            'setting_value' => "event-{$this->event->id}/match-summary/test.png",
        ]);

        $uri = MatchSummaryLogos::dataUri($this->event, 'league');
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
        $decoded = base64_decode(substr($uri, 22));
        $this->assertSame($file, $decoded);
    }

    public function test_remove_logo_clears_setting(): void
    {
        Storage::fake('local');
        EventSetting::create([
            'event_id' => $this->event->id,
            'setting_key' => 'match_summary_league_logo',
            'setting_value' => "event-{$this->event->id}/match-summary/old.png",
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('internal.events.settings.update', $this->event), [
                'public_tagline' => 'Test',
                'registration_notice' => '',
                'default_match_duration_minutes' => 60,
                'max_roster_size' => 18,
                'remove_league_logo' => '1',
            ]);

        $response->assertRedirect();
        $this->assertNull(EventSetting::where('event_id', $this->event->id)
            ->where('setting_key', 'match_summary_league_logo')
            ->value('setting_value'));
    }

    public function test_upload_requires_admin_auth(): void
    {
        $upload = tmpfile();
        fwrite($upload, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $path = stream_get_meta_data($upload)['uri'];

        $response = $this->post(route('internal.events.settings.update', $this->event), [
            'match_summary_league_logo' => new UploadedFile($path, 'league.png', 'image/png', null, true),
        ]);

        $response->assertRedirect(route('login'));
        fclose($upload);
    }

    public function test_sponsor_logo_upload_stores_separately(): void
    {
        Storage::fake('local');
        $file = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $upload = tmpfile();
        fwrite($upload, $file);
        $path = stream_get_meta_data($upload)['uri'];

        $this->actingAs($this->admin)
            ->post(route('internal.events.settings.update', $this->event), [
                'public_tagline' => '',
                'registration_notice' => '',
                'default_match_duration_minutes' => 60,
                'max_roster_size' => 18,
                'match_summary_sponsor_logo' => new UploadedFile($path, 'sponsor.png', 'image/png', null, true),
            ]);

        $stored = EventSetting::where('event_id', $this->event->id)
            ->where('setting_key', 'match_summary_sponsor_logo')
            ->value('setting_value');
        $this->assertStringStartsWith("event-{$this->event->id}/match-summary/", $stored);
        Storage::disk('local')->assertExists($stored);
        fclose($upload);
    }

    public function test_oversized_image_rejected(): void
    {
        $upload = tmpfile();
        fwrite($upload, str_repeat('x', 2097153));
        $path = stream_get_meta_data($upload)['uri'];

        $response = $this->actingAs($this->admin)
            ->post(route('internal.events.settings.update', $this->event), [
                'public_tagline' => '',
                'registration_notice' => '',
                'default_match_duration_minutes' => 60,
                'max_roster_size' => 18,
                'match_summary_league_logo' => new UploadedFile($path, 'huge.png', 'image/png', null, true),
            ]);

        $response->assertSessionHasErrors('match_summary_league_logo');
        fclose($upload);
    }

    public function test_unprivileged_user_cannot_change_logos(): void
    {
        $this->actingAs(User::factory()->create(['status' => 'active']))
            ->post(route('internal.events.settings.update', $this->event), ['remove_league_logo' => 1])
            ->assertForbidden();
        $this->assertDatabaseMissing('event_settings', ['event_id' => $this->event->id]);
    }

    public function test_replacement_preserves_old_file_and_blank_submission_keeps_new_logo(): void
    {
        Storage::fake('local');
        $old = "event-{$this->event->id}/match-summary/old.png";
        Storage::disk('local')->put($old, 'old');
        EventSetting::create(['event_id' => $this->event->id, 'setting_key' => 'match_summary_league_logo', 'setting_value' => $old]);
        $payload = ['default_match_duration_minutes' => 60, 'max_roster_size' => 18];
        $this->actingAs($this->admin)->post(route('internal.events.settings.update', $this->event), $payload + [
            'match_summary_league_logo' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $new = $this->event->eventSettings()->where('setting_key', 'match_summary_league_logo')->value('setting_value');
        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertExists([$old, $new]);
        $this->post(route('internal.events.settings.update', $this->event), $payload)->assertSessionHasNoErrors();
        $this->assertSame($new, $this->event->eventSettings()->where('setting_key', 'match_summary_league_logo')->value('setting_value'));
    }

    public function test_invalid_paths_and_missing_uploads_use_reference_logo(): void
    {
        $default = MatchSummaryLogos::dataUri($this->event, 'league');
        foreach (['../../.env', 'https://example.com/logo.png', 'event-999/match-summary/a.png', "event-{$this->event->id}/match-summary/missing.png"] as $path) {
            EventSetting::updateOrCreate(['event_id' => $this->event->id, 'setting_key' => 'match_summary_league_logo'], ['setting_value' => $path]);
            $this->assertSame($default, MatchSummaryLogos::dataUri($this->event, 'league'));
        }
    }

    public function test_oversized_dimensions_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('internal.events.settings.update', $this->event), [
            'default_match_duration_minutes' => 60,
            'max_roster_size' => 18,
            'match_summary_sponsor_logo' => UploadedFile::fake()->image('wide.png', 2049, 1),
        ])->assertSessionHasErrors('match_summary_sponsor_logo');
    }

    public function test_pdf_export_embeds_uploaded_logos(): void
    {
        $this->seed(MatchSummaryPocSeeder::class);
        $this->event = MatchSummary::sole()->match->competition->event;
        Storage::fake('local');
        $leagueFile = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('local')->put("event-{$this->event->id}/match-summary/league.png", $leagueFile);
        EventSetting::create([
            'event_id' => $this->event->id,
            'setting_key' => 'match_summary_league_logo',
            'setting_value' => "event-{$this->event->id}/match-summary/league.png",
        ]);

        $summary = MatchSummary::sole();
        $html = app(MatchSummaryPdfExporter::class)->html($summary);

        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString(base64_encode($leagueFile), $html);
    }
}
