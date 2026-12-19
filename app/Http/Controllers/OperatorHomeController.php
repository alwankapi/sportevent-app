<?php

namespace App\Http\Controllers;

use App\Models\MatchGame;
use App\Support\AdminEventContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorHomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless(AdminEventContext::hasOperatorAccess($user), 403);

        $hasGlobalMatchAccess = $user->hasPermission('matches.score.update') || $user->hasPermission('match_lineups.view');

        $showHistory = $request->query('tampilan') === 'riwayat';
        $activeEventId = AdminEventContext::activeEventId($user);
        $history = fn (Builder $query) => $query->whereIn('status', ['finished', 'cancelled'])
            ->orWhereRelation('competition', 'status', 'archived')
            ->orWhereRelation('competition.event', 'status', 'archived');

        $query = MatchGame::query()
            ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->when($activeEventId !== null, fn ($query) => $query->whereRelation('competition', 'event_id', $activeEventId));

        if (! $hasGlobalMatchAccess) {
            $query->withWhereHas('assignments', fn ($assignments) => $assignments
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereRelation('role', 'scope', 'match')
                ->with('role.permissions'));
        }

        if ($showHistory) {
            $query->where($history);
        } else {
            $query->whereNot($history)
                ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'break' THEN 1 WHEN 'scheduled' THEN 2 ELSE 3 END");
        }

        $matches = $query->orderByRaw('starts_at IS NULL')
            ->orderBy('starts_at', $showHistory ? 'desc' : 'asc')
            ->orderBy('id', $showHistory ? 'desc' : 'asc')
            ->get();

        $matchPermissions = $hasGlobalMatchAccess ? collect() : $matches->mapWithKeys(fn (MatchGame $match) => [
            $match->id => $match->assignments->flatMap(fn ($assignment) => $assignment->role->permissions->pluck('code')),
        ]);

        return view('admin.operator.home', [
            'title' => 'Konsol Operator',
            'showHistory' => $showHistory,
            'matchesByEvent' => $matches->groupBy(['competition.event_id', 'competition_id']),
            'hasGlobalMatchAccess' => $hasGlobalMatchAccess,
            'matchPermissions' => $matchPermissions,
        ]);
    }
}
