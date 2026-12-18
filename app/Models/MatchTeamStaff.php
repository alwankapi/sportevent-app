<?php

namespace App\Models;

use Database\Factories\MatchTeamStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'team_competition_id', 'role', 'name'])]
class MatchTeamStaff extends Model
{
    /** @use HasFactory<MatchTeamStaffFactory> */
    use HasFactory;

    protected $table = 'match_team_staff';

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'team_competition_id');
    }
}
