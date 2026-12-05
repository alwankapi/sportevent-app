<?php

namespace App\Models;

use Database\Factories\SubmissionPlayerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'team_registration_submission_id', 'full_name', 'jersey_number',
    'position', 'approved_competition_roster_id', 'nik', 'photo_path', 'ktp_path',
])]
class SubmissionPlayer extends Model
{
    /** @use HasFactory<SubmissionPlayerFactory> */
    use HasFactory;

    protected $hidden = ['nik', 'photo_path', 'ktp_path'];

    protected function casts(): array
    {
        return ['nik' => 'encrypted'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(TeamRegistrationSubmission::class, 'team_registration_submission_id');
    }

    public function approvedRoster(): BelongsTo
    {
        return $this->belongsTo(CompetitionRoster::class, 'approved_competition_roster_id');
    }
}
