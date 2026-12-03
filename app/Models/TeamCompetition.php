<?php

namespace App\Models;

use Database\Factories\TeamCompetitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'competition_id', 'team_id', 'registration_code', 'status', 'seed_number',
    'registered_at', 'approved_by', 'approved_at',
])]
class TeamCompetition extends Model
{
    /** @use HasFactory<TeamCompetitionFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'approved'];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function rosters(): HasMany
    {
        return $this->hasMany(CompetitionRoster::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function groupPlacement(): HasOne
    {
        return $this->hasOne(GroupTeam::class);
    }
}
