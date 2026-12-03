<?php

namespace App\Models;

use Database\Factories\MatchLineupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'match_id', 'team_competition_id', 'status', 'version',
    'updated_by', 'submitted_by', 'submitted_at',
])]
class MatchLineup extends Model
{
    /** @use HasFactory<MatchLineupFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'draft', 'version' => 1];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'version' => 'integer'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function players(): HasMany
    {
        return $this->hasMany(MatchLineupPlayer::class);
    }

    public function isTeamParticipant(): bool
    {
        if (! $this->relationLoaded('match')) {
            $this->load('match');
        }

        return $this->match !== null
            && in_array($this->team_competition_id, [$this->match->home_team_competition_id, $this->match->away_team_competition_id], true);
    }
}
