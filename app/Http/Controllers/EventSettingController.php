<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSetting;
use App\Support\CoreAccess;
use App\Support\MatchSummaryLogos;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EventSettingController extends Controller
{
    public const KEYS = [
        'public_tagline',
        'registration_notice',
        'default_match_duration_minutes',
        'max_roster_size',
        'allow_live_polling',
        'match_summary_league_logo',
        'match_summary_sponsor_logo',
    ];

    public function index(Request $request, Event $event): View
    {
        abort_unless(CoreAccess::allows($request->user(), 'events', 'update', $event->id), 403);

        $settings = $event->eventSettings()
            ->pluck('setting_value', 'setting_key')
            ->all();

        return view('admin.events.settings', [
            'title' => 'Pengaturan Event · '.$event->name,
            'event' => $event,
            'settings' => $settings,
            'logoPreviews' => [
                'league' => MatchSummaryLogos::dataUri($event, 'league'),
                'sponsor' => MatchSummaryLogos::dataUri($event, 'sponsor'),
            ],
        ]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        abort_unless(CoreAccess::allows($request->user(), 'events', 'update', $event->id), 403);

        $data = $request->validate([
            'public_tagline' => ['nullable', 'string', 'max:200'],
            'registration_notice' => ['nullable', 'string', 'max:1000'],
            'default_match_duration_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'max_roster_size' => ['required', 'integer', 'min:1', 'max:60'],
            'allow_live_polling' => ['nullable', 'boolean'],
            'match_summary_league_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'match_summary_sponsor_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'remove_league_logo' => ['nullable', 'boolean'],
            'remove_sponsor_logo' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'public_tagline' => trim((string) ($data['public_tagline'] ?? '')),
            'registration_notice' => trim((string) ($data['registration_notice'] ?? '')),
            'default_match_duration_minutes' => (int) $data['default_match_duration_minutes'],
            'max_roster_size' => (int) $data['max_roster_size'],
            'allow_live_polling' => (bool) ($data['allow_live_polling'] ?? false),
        ];

        $stored = [];
        try {
            foreach (['league', 'sponsor'] as $kind) {
                $key = "match_summary_{$kind}_logo";
                if ($request->hasFile($key)) {
                    $path = $request->file($key)->store("event-{$event->id}/match-summary", 'local');
                    if ($path === false) {
                        throw new \RuntimeException('Logo gagal disimpan. Pengaturan lama tidak diubah.');
                    }
                    $stored[] = $path;
                    $payload[$key] = $path;
                } elseif ($request->boolean("remove_{$kind}_logo")) {
                    $payload[$key] = null;
                }
            }
            DB::transaction(function () use ($request, $event, $payload): void {
                Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
                $before = EventSetting::where('event_id', $event->id)->pluck('setting_value', 'setting_key')->all();
                foreach ($payload as $key => $value) {
                    EventSetting::updateOrCreate(
                        ['event_id' => $event->id, 'setting_key' => $key],
                        ['setting_value' => $value],
                    );
                }
                DB::table('activity_logs')->insert([
                    'actor_user_id' => $request->user()->id,
                    'event_id' => $event->id,
                    'action' => 'event.settings.updated',
                    'subject_type' => 'event',
                    'subject_id' => $event->id,
                    'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                    'after_data' => json_encode($payload, JSON_THROW_ON_ERROR),
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                    'occurred_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($stored);
            throw $exception;
        }
        // ponytail: retain replaced logos for rollback; add retention cleanup when storage needs it.

        return to_route('internal.events.settings.index', $event)->with('status', 'Pengaturan event berhasil disimpan.');
    }
}
