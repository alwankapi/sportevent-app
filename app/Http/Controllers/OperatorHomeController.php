<?php

namespace App\Http\Controllers;

use App\Models\MatchGame;
use App\Models\MatchUserAssignment;
use App\Support\AdminEventContext;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class OperatorHomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        abort_unless(AdminEventContext::hasOperatorAccess($user), 403);

        $hasGlobalMatchAccess = $user->hasPermission('matches.score.update') || $user->hasPermission('match_lineups.view');

        if ($hasGlobalMatchAccess) {
            $activeEventId = AdminEventContext::activeEventId($user);
            $matches = MatchGame::query()
                ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
                ->when($activeEventId !== null, fn ($query) => $query->whereHas('competition', fn ($comp) => $comp->where('event_id', $activeEventId)))
                ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'break' THEN 1 WHEN 'scheduled' THEN 2 ELSE 3 END")
                ->orderBy('starts_at')
                ->limit(30)
                ->get();

            $matchPermissions = collect();
        } else {
            /** @var Collection<int, MatchUserAssignment> $assignments */
            $assignments = MatchUserAssignment::query()
                ->with([
                    'role.permissions',
                    'match.competition.event',
                    'match.competition.sport',
                    'match.homeTeam.team',
                    'match.awayTeam.team',
                    'match.venue.venue',
                ])
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereHas('role', fn ($query) => $query->where('scope', 'match'))
                ->get();

            $matches = $assignments
                ->pluck('match')
                ->filter()
                ->unique('id')
                ->sortBy(fn (MatchGame $match): array => [
                    match ($match->status) {
                        'live' => 0,
                        'break' => 1,
                        'scheduled' => 2,
                        default => 3,
                    },
                    $match->starts_at?->timestamp ?? PHP_INT_MAX,
                ])
                ->values();

            $matchPermissions = $assignments
                ->groupBy('match_id')
                ->map(fn (Collection $rows) => $rows->flatMap(fn (MatchUserAssignment $row) => $row->role?->permissions?->pluck('code') ?? collect())->unique()->values());
        }

        return view('admin.operator.home', [
            'title' => 'Konsol Operator',
            'matches' => $matches,
            'hasGlobalMatchAccess' => $hasGlobalMatchAccess,
            'matchPermissions' => $matchPermissions,
        ]);
    }
}
