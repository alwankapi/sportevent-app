<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Player;
use App\Models\Sport;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class CoreAccess
{
    public const MODELS = ['sports' => Sport::class, 'events' => Event::class, 'teams' => Team::class, 'players' => Player::class];

    public static function assignments(User $user, string $ability): Builder
    {
        return EventUserAssignment::query()->where('user_id', $user->id)->where('status', 'active')
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('role', fn (Builder $q) => $q->where('scope', 'event')->whereHas('permissions', fn (Builder $p) => $p->where('code', 'events.'.$ability)));
    }

    public static function allows(User $user, string $resource, string $ability, ?int $id = null): bool
    {
        if (! $user->isActive() || ! isset(self::MODELS[$resource])) {
            return false;
        }
        if ($user->hasPermission($resource.'.'.$ability)) {
            return true;
        }

        return $resource === 'events' && $ability !== 'create'
            && self::assignments($user, $ability)->when($id !== null, fn (Builder $q) => $q->where('event_id', $id))->exists();
    }

    public static function query(User $user, string $resource, string $ability = 'view'): Builder
    {
        abort_unless(self::allows($user, $resource, $ability), 403);
        $query = self::MODELS[$resource]::query();
        if ($resource === 'events' && ! $user->hasPermission('events.'.$ability)) {
            $query->whereIn('id', self::assignments($user, $ability)->select('event_id'));
        }

        return $query;
    }
}
