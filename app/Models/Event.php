<?php

namespace App\Models;

use App\Support\RegistrationStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'description', 'organizer_name', 'location', 'timezone',
    'starts_on', 'ends_on', 'logo_path', 'poster_path', 'contact_name',
    'contact_email', 'contact_phone', 'website_url', 'status', 'published_at',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'draft',
        'timezone' => 'Asia/Jakarta',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function competitions(): HasMany
    {
        return $this->hasMany(Competition::class);
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }

    public function eventSettings(): HasMany
    {
        return $this->hasMany(EventSetting::class);
    }

    public function eventUserAssignments(): HasMany
    {
        return $this->hasMany(EventUserAssignment::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isInProgress(): bool
    {
        $today = now($this->timezone ?: 'Asia/Jakarta')->toDateString();

        return $this->isPublished()
            && $this->starts_on !== null
            && $this->ends_on !== null
            && $this->starts_on->toDateString() <= $today
            && $this->ends_on->toDateString() >= $today;
    }

    public function registrationStatus(): RegistrationStatus
    {
        $statuses = $this->competitions->map->registrationStatus();

        foreach ([RegistrationStatus::Open, RegistrationStatus::Upcoming, RegistrationStatus::Closed] as $status) {
            if ($statuses->containsStrict($status)) {
                return $status;
            }
        }

        return RegistrationStatus::Unavailable;
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at !== null;
    }
}
