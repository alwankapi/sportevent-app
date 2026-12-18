<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\MatchGame;
use Illuminate\Validation\ValidationException;

class DeleteCompetition
{
    public function handle(Competition $competition): void
    {
        if (MatchGame::where('competition_id', $competition->id)->exists()
            || $competition->submissions()->exists()
            || $competition->teamCompetitions()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Kompetisi memiliki pertandingan, pendaftaran, atau tim. Simpan sebagai arsip agar riwayat tidak hilang.',
            ]);
        }

        $competition->groups()->delete();
        $competition->stages()->delete();
        $competition->competitionVenues()->delete();
        $competition->ruleSets()->delete();
        $competition->delete();
    }
}
