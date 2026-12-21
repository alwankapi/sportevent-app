<?php

namespace App\Models;

use App\Support\RegistrationStatus;
use Database\Factories\CompetitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event_id', 'sport_id', 'name', 'slug', 'description', 'format', 'status',
    'registration_opens_at', 'registration_closes_at',
])]
class Competition extends Model
{
    /** @use HasFactory<CompetitionFactory> */
    use HasFactory;

    protected $attributes = [
        'format' => 'group_stage',
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function publiclyVisible(Builder $query): void
    {
        $query->whereNotIn('status', ['draft', 'archived'])->whereRelation('event', 'status', 'published');
    }

    #[Scope]
    protected function openForRegistration(Builder $query): void
    {
        $query->where('status', 'registration_open')
            ->whereHas('event', fn (Builder $eventQuery) => $eventQuery->where('status', 'published'))
            ->where('registration_opens_at', '<=', now())
            ->where('registration_closes_at', '>', now());
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function teamCompetitions(): HasMany
    {
        return $this->hasMany(TeamCompetition::class);
    }

    public function rosters(): HasMany
    {
        return $this->hasMany(CompetitionRoster::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(TeamRegistrationSubmission::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(CompetitionStage::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(CompetitionGroup::class);
    }

    public function competitionVenues(): HasMany
    {
        return $this->hasMany(CompetitionVenue::class);
    }

    public function groupTeams(): HasMany
    {
        return $this->hasMany(GroupTeam::class);
    }

    public function ruleSets(): HasMany
    {
        return $this->hasMany(CompetitionRuleSet::class);
    }

    public function activeRuleSet(): BelongsTo
    {
        return $this->belongsTo(CompetitionRuleSet::class, 'active_rule_set_id');
    }

    public function hasStandingsPhase(): bool
    {
        if ($this->groups->isNotEmpty() || $this->stages->whereIn('stage_type', ['league', 'group', 'group_stage'])->isNotEmpty()) {
            return true;
        }

        return ! $this->hasKnockoutPhase();
    }

    public function hasKnockoutPhase(): bool
    {
        return $this->format === 'knockout'
            || $this->stages->whereIn('stage_type', ['knockout', 'final', 'placement'])->isNotEmpty();
    }

    public function isRegistrationOpen(): bool
    {
        return $this->status === 'registration_open'
            && $this->event?->isPublished()
            && $this->registration_opens_at !== null
            && $this->registration_closes_at !== null
            && now()->gte($this->registration_opens_at)
            && now()->lt($this->registration_closes_at);
    }

    public function registrationStatus(): RegistrationStatus
    {
        if ($this->status !== 'registration_open'
            || ! $this->event?->isPublished()
            || $this->registration_opens_at === null
            || $this->registration_closes_at === null
        ) {
            return RegistrationStatus::Unavailable;
        }

        $now = now();

        if ($now->lt($this->registration_opens_at)) {
            return RegistrationStatus::Upcoming;
        }

        if ($now->gte($this->registration_closes_at)) {
            return RegistrationStatus::Closed;
        }

        return RegistrationStatus::Open;
    }
}
