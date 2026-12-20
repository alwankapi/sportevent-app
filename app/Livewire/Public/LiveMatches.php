<?php

namespace App\Livewire\Public;

use App\Models\MatchGame;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class LiveMatches extends Component
{
    #[Locked]
    public ?int $eventId = null;

    #[Locked]
    public ?int $competitionId = null;

    public function render(): View
    {
        $matches = MatchGame::publicFixtures($this->eventId, $this->competitionId)->live()->get();

        return view('livewire.public.live-matches', [
            'matches' => $matches,
            'updatedAt' => now('Asia/Jakarta')->format('H:i:s').' WIB',
        ]);
    }
}
