<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CompetitionAccess
{
    /**
     * Query active, non-expired event-scoped assignments granting the given permission code.
     */
    public static function assignmentsForPermission(User $user, string $permissionCode): Builder
    {
        return EventUserAssignment::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('role', fn (Builder $query) => $query
                ->where('scope', 'event')
                ->whereHas('permissions', fn (Builder $permissions) => $permissions->where('code', $permissionCode)));
    }

    /**
     * Query active, non-expired event-scoped assignments granting the given competition ability.
     */
    public static function assignments(User $user, string $ability): Builder
    {
        return self::assignmentsForPermission($user, 'competitions.'.$ability);
    }

    /**
     * Determine whether the user can exercise the given permission on at least one event.
     */
    public static function allowsAnyPermission(User $user, string $permissionCode): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->hasPermission($permissionCode)) {
            return true;
        }

        return self::assignmentsForPermission($user, $permissionCode)->exists();
    }

    /**
     * Determine whether the user can exercise the given permission on a specific event.
     */
    public static function allowsEventPermission(User $user, int $eventId, string $permissionCode): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->hasPermission($permissionCode)) {
            return true;
        }

        return self::assignmentsForPermission($user, $permissionCode)
            ->where('event_id', $eventId)
            ->exists();
    }

    /**
     * Determine whether the user can exercise the given competition ability on at least one event.
     */
    public static function allowsAny(User $user, string $ability): bool
    {
        return self::allowsAnyPermission($user, 'competitions.'.$ability);
    }

    /**
     * Determine whether the user can exercise the given competition ability on a specific event.
     */
    public static function allowsEvent(User $user, int $eventId, string $ability): bool
    {
        return self::allowsEventPermission($user, $eventId, 'competitions.'.$ability);
    }

    /**
     * Scope non-archived events accessible for the given competition ability.
     */
    public static function eventsQuery(User $user, string $ability): Builder
    {
        abort_unless(self::allowsAny($user, $ability), 403);

        $query = Event::query()->where('status', '!=', 'archived');

        if (! $user->hasPermission('competitions.'.$ability)) {
            $query->whereIn('id', self::assignments($user, $ability)->select('event_id'));
        }

        return $query;
    }

    /**
     * Scope competitions accessible for the given competition ability.
     */
    public static function competitionsQuery(User $user, string $ability = 'view'): Builder
    {
        abort_unless(self::allowsAny($user, $ability), 403);

        $query = Competition::query();

        if (! $user->hasPermission('competitions.'.$ability)) {
            $query->whereIn('event_id', self::assignments($user, $ability)->select('event_id'));
        }

        return $query;
    }
}
