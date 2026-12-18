<?php

namespace App\Support;

use App\Models\Event;
use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

class AdminEventContext
{
    public const SESSION_KEY = 'admin_active_event_id';

    /**
     * Daftar event yang boleh diakses oleh user saat ini.
     *
     * @return Collection<int, Event>
     */
    public static function availableEvents(User $user): Collection
    {
        if (! $user->isActive()) {
            return collect();
        }

        if ($user->hasPermission('events.view')) {
            return Event::query()
                ->where('status', '!=', 'archived')
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->get();
        }

        $assignedEventIds = CoreAccess::assignments($user, 'view')->pluck('event_id');
        if ($assignedEventIds->isNotEmpty()) {
            return Event::query()
                ->whereIn('id', $assignedEventIds)
                ->where('status', '!=', 'archived')
                ->orderByDesc('starts_on')
                ->orderByDesc('id')
                ->get();
        }

        return collect();
    }

    /**
     * ID event aktif dari session yang telah divalidasi terhadap izin user.
     */
    public static function activeEventId(User $user): ?int
    {
        $selected = session(self::SESSION_KEY);
        if (! is_numeric($selected)) {
            return null;
        }

        $eventId = (int) $selected;
        if ($eventId <= 0 || ! CoreAccess::allows($user, 'events', 'view', $eventId)
            || ! Event::whereKey($eventId)->where('status', '!=', 'archived')->exists()) {
            session()->forget(self::SESSION_KEY);

            return null;
        }

        return $eventId;
    }

    public static function activeEvent(User $user): ?Event
    {
        $eventId = self::activeEventId($user);

        return $eventId !== null ? Event::find($eventId) : null;
    }

    public static function hasOperatorAccess(User $user): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->hasPermission('matches.score.update') || $user->hasPermission('match_lineups.view')) {
            return true;
        }

        return MatchUserAssignment::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    public static function allowsMatch(User $user, MatchGame $match, string $permission, string $eventAbility = 'update'): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        $match->loadMissing('competition.event');

        if ($user->hasRole('super_admin') && $user->hasPermission($permission)) {
            return true;
        }

        if (CoreAccess::allows($user, 'events', $eventAbility, $match->competition->event_id)
            && $user->hasPermission($permission)) {
            return true;
        }

        return MatchUserAssignment::query()
            ->where('match_id', $match->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('scope', 'match')->whereHas('permissions', fn ($p) => $p->where('code', $permission)))
            ->exists();
    }

    public static function allowsMatchPermission(User $user, MatchGame $match, string $permission): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        $match->loadMissing('competition.event');

        if (CompetitionAccess::allowsEventPermission($user, $match->competition->event_id, $permission)) {
            return true;
        }

        return MatchUserAssignment::query()
            ->where('match_id', $match->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->where('scope', 'match')->whereHas('permissions', fn ($p) => $p->where('code', $permission)))
            ->exists();
    }
}
