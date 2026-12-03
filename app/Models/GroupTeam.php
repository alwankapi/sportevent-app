<?php

namespace App\Models;

use Database\Factories\GroupTeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['competition_id', 'competition_group_id', 'team_competition_id', 'seed_number'])]
class GroupTeam extends Model
{
    /** @use HasFactory<GroupTeamFactory> */
    use HasFactory;

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(CompetitionGroup::class, 'competition_group_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class);
    }
}
