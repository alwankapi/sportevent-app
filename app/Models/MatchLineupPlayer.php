<?php

namespace App\Models;

use Database\Factories\MatchLineupPlayerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'match_lineup_id', 'team_competition_id', 'competition_roster_id',
    'full_name_snapshot', 'jersey_number_snapshot', 'position_snapshot',
    'lineup_role', 'is_starter', 'is_captain', 'sequence_number',
])]
class MatchLineupPlayer extends Model
{
    /** @use HasFactory<MatchLineupPlayerFactory> */
    use HasFactory;

    protected $attributes = ['lineup_role' => 'player', 'is_starter' => true, 'is_captain' => false];

    protected function casts(): array
    {
        return ['is_captain' => 'boolean', 'is_starter' => 'boolean', 'sequence_number' => 'integer'];
    }

    public function lineup(): BelongsTo
    {
        return $this->belongsTo(MatchLineup::class, 'match_lineup_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class);
    }

    public function roster(): BelongsTo
    {
        return $this->belongsTo(CompetitionRoster::class, 'competition_roster_id');
    }
}
