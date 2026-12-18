<?php

namespace App\Models;

use Database\Factories\MatchEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'competition_id', 'competition_roster_id', 'related_roster_id', 'team_competition_id', 'event_type', 'period_number', 'clock_minute', 'occurred_at', 'event_data', 'created_by', 'client_uuid', 'stoppage_minute', 'voided_at', 'void_reason', 'voided_by'])]
class MatchEvent extends Model
{
    /** @use HasFactory<MatchEventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['period_number' => 'integer', 'clock_minute' => 'integer', 'stoppage_minute' => 'integer', 'voided_at' => 'datetime', 'occurred_at' => 'datetime', 'event_data' => 'array'];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function competitionRoster(): BelongsTo
    {
        return $this->belongsTo(CompetitionRoster::class, 'competition_roster_id');
    }

    public function relatedRoster(): BelongsTo
    {
        return $this->belongsTo(CompetitionRoster::class, 'related_roster_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
