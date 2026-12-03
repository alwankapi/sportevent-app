<?php

namespace App\Livewire\Public;

use App\Models\MatchGame;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Component;

class LiveMatches extends Component
{
    public function render(): View
    {
        /** @var Collection<int, MatchGame> $matches */
        $matches = MatchGame::query()
            ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->where('status', 'live')
            ->where('is_result_confirmed', false)
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderBy('starts_at')
            ->get();

        return view('livewire.public.live-matches', [
            'matches' => $matches,
            'updatedAt' => now('Asia/Jakarta')->format('H:i:s').' WIB',
        ]);
    }
}
