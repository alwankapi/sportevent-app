<?php

namespace App\Models;

use Database\Factories\MatchTeamDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['match_id', 'team_competition_id', 'shirt_color', 'shorts_color', 'socks_color'])]
class MatchTeamDetail extends Model
{
    /** @use HasFactory<MatchTeamDetailFactory> */
    use HasFactory;

    public function match(): BelongsTo
    {
        return $this->belongsTo(MatchGame::class, 'match_id');
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'team_competition_id');
    }
}
