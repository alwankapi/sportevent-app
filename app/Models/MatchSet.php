<?php

namespace App\Models;

use Database\Factories\MatchSetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'set_number', 'home_points', 'away_points', 'status', 'winner_team_competition_id', 'started_at', 'ended_at'])]
class MatchSet extends Model
{
    /** @use HasFactory<MatchSetFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'pending', 'home_points' => 0, 'away_points' => 0];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'home_points' => 'integer', 'away_points' => 'integer'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'winner_team_competition_id');
    }
}
