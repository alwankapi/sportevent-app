<?php

namespace App\Support;

use App\Models\Event;
use Illuminate\Support\Facades\Storage;

class MatchSummaryLogos
{
    public static function dataUri(Event $event, string $kind): string
    {
        if (! in_array($kind, ['league', 'sponsor'], true)) {
            throw new \InvalidArgumentException('Unknown Match Summary logo.');
        }
        $path = $event->eventSettings()->where('setting_key', "match_summary_{$kind}_logo")->value('setting_value');
        $bytes = false;
        if (is_string($path) && preg_match('/\Aevent-'.preg_quote((string) $event->id, '/').'\/match-summary\/[a-zA-Z0-9]+\.(png|jpg|jpeg)\z/', $path) && Storage::disk('local')->exists($path) && Storage::disk('local')->size($path) <= 2097152) {
            $bytes = Storage::disk('local')->get($path);
        }
        $info = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
        if (! $info || ! in_array($info['mime'], ['image/png', 'image/jpeg'], true)) {
            $bytes = file_get_contents(public_path("media/match-summary-{$kind}.png"));
            $info = ['mime' => 'image/png'];
        }

        return 'data:'.$info['mime'].';base64,'.base64_encode($bytes);
    }
}
