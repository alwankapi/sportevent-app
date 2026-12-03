<?php

namespace App\Models;

use Database\Factories\TeamRegistrationSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'competition_id', 'idempotency_key', 'reference_code', 'request_hash', 'team_name',
    'organization_name', 'city', 'contact_name', 'contact_phone', 'contact_email',
    'privacy_notice_version', 'privacy_accepted_at', 'ip_hash', 'status',
    'approved_team_competition_id', 'reviewed_by', 'reviewed_at', 'review_reason',
    'submitted_at', 'logo_path',
])]
class TeamRegistrationSubmission extends Model
{
    /** @use HasFactory<TeamRegistrationSubmissionFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'pending'];

    /**
     * Kontak privat dan hash IP tidak ikut ter-serialize secara tidak sengaja.
     *
     * @var list<string>
     */
    protected $hidden = ['contact_name', 'contact_phone', 'contact_email', 'ip_hash'];

    protected static function booted(): void
    {
        static::replicating(function (self $submission): void {
            if ($submission->reference_code !== null) {
                $submission->reference_code = 'REG-'.strtoupper(Str::random(8));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'privacy_accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function approvedTeamCompetition(): BelongsTo
    {
        return $this->belongsTo(TeamCompetition::class, 'approved_team_competition_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function players(): HasMany
    {
        return $this->hasMany(SubmissionPlayer::class);
    }
}
