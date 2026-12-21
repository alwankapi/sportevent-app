<?php

namespace App\Livewire\Public;

use App\Models\MatchGame;
use App\Support\MatchPeriodService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LiveMatches extends Component
{
    #[Locked]
    public ?int $eventId = null;

    #[Locked]
    public ?int $competitionId = null;

    public function render(MatchPeriodService $periods): View
    {
        $matches = MatchGame::publicFixtures($this->eventId, $this->competitionId)->live()
            ->with([
                'ruleSet', 'stage', 'sets',
                'periods' => fn ($query) => $query->whereNotNull('started_at')->whereNull('ended_at'),
                'events' => fn ($query) => $query->whereNull('voided_at')->reorder('occurred_at', 'desc')->orderByDesc('id'),
                'events.competitionRoster.player', 'events.relatedRoster.player',
                'lineups.players' => fn ($query) => $query->orderByDesc('is_starter')->orderBy('sequence_number')->orderBy('id'),
            ])->get();

        $clocks = $matches->mapWithKeys(fn (MatchGame $match): array => [
            $match->id => $periods->clockForPeriod($match, $match->periods->last()),
        ]);

        return view('livewire.public.live-matches', [
            'clocks' => $clocks,
            'matches' => $matches,
            'updatedAt' => now('Asia/Jakarta')->format('H:i:s').' WIB',
        ]);
    }
}
