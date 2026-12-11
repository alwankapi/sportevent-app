<?php

namespace App\Models;

use Database\Factories\CompetitionRosterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'competition_id', 'team_competition_id', 'player_id', 'jersey_number',
    'position', 'is_starter', 'is_captain', 'status', 'registered_on', 'approved_by', 'approved_at',
    'nik', 'photo_path', 'ktp_path',
])]
class CompetitionRoster extends Model
{
    /** @use HasFactory<CompetitionRosterFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'pending', 'is_captain' => false, 'is_starter' => true];

    protected $hidden = ['nik', 'photo_path', 'ktp_path'];

    protected function casts(): array
    {
        return [
            'is_captain' => 'boolean',
            'is_starter' => 'boolean',
            'registered_on' => 'date',
            'approved_at' => 'datetime',
            'nik' => 'encrypted',
        ];
    }

    public function isVerified(): bool
    {
        return filled($this->photo_path) && filled($this->ktp_path);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function teamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
