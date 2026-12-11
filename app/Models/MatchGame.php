<?php

namespace App\Models;

use Database\Factories\MatchGameFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'competition_id', 'stage_id', 'group_id', 'rule_set_id',
    'source_home_match_id', 'source_away_match_id', 'bracket_round', 'bracket_position',
    'home_team_competition_id', 'away_team_competition_id', 'competition_venue_id',
    'winner_team_competition_id', 'created_by', 'round_name', 'match_number',
    'starts_at', 'ends_at', 'status', 'home_score', 'away_score',
    'home_penalty_score', 'away_penalty_score',
    'is_result_confirmed', 'result_confirmed_at',
])]
class MatchGame extends Model
{
    /** @use HasFactory<MatchGameFactory> */
    use HasFactory;

    protected $table = 'matches';

    protected $attributes = ['status' => 'scheduled', 'is_result_confirmed' => false];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'result_confirmed_at' => 'datetime',
            'is_result_confirmed' => 'boolean',
            'home_score' => 'integer',
            'away_score' => 'integer',
            'home_penalty_score' => 'integer',
            'away_penalty_score' => 'integer',
        ];
    }

    public function hasPenaltyShootout(): bool
    {
        return $this->home_penalty_score !== null && $this->away_penalty_score !== null;
    }

    public function requiresWinner(): bool
    {
        return $this->bracket_round !== null
            || in_array($this->stage?->stage_type, ['knockout', 'final', 'placement'], true);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CompetitionStage::class, 'stage_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CompetitionGroup::class, 'group_id');
    }

    public function ruleSet(): BelongsTo
    {
        return $this->belongsTo(CompetitionRuleSet::class, 'rule_set_id');
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'home_team_competition_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'away_team_competition_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'winner_team_competition_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(CompetitionVenue::class, 'competition_venue_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MatchUserAssignment::class, 'match_id');
    }

    public function sets(): HasMany
    {
        return $this->hasMany(MatchSet::class, 'match_id')->orderBy('set_number');
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'match_id')->orderBy('occurred_at');
    }

    public function resultRevisions(): HasMany
    {
        return $this->hasMany(MatchResultRevision::class, 'match_id')->orderByDesc('occurred_at');
    }

    public function sourceHomeMatch(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'source_home_match_id');
    }

    public function sourceAwayMatch(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'source_away_match_id');
    }
}
