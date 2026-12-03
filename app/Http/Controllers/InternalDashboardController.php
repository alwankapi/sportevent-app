<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\TeamRegistrationSubmission;
use App\Support\AdminEventContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InternalDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $activeEvent = AdminEventContext::activeEvent($user);
        $activeEventId = $activeEvent?->id;

        $pendingQuery = TeamRegistrationSubmission::query()
            ->with(['competition.event', 'players'])
            ->where('status', 'pending')
            ->when($activeEventId !== null, fn ($query) => $query->whereHas('competition', fn ($comp) => $comp->where('event_id', $activeEventId)));

        $pendingRegistrationsCount = (clone $pendingQuery)->count();
        $pendingSubmissions = $pendingQuery
            ->orderBy('submitted_at')
            ->limit(5)
            ->get();

        $liveMatchesCount = MatchGame::query()
            ->where('status', 'live')
            ->where('is_result_confirmed', false)
            ->when($activeEventId !== null, fn ($query) => $query->whereHas('competition', fn ($comp) => $comp->where('event_id', $activeEventId)))
            ->count();

        $activeMatches = MatchGame::query()
            ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->whereIn('status', ['live', 'break', 'scheduled'])
            ->where('is_result_confirmed', false)
            ->when($activeEventId !== null, fn ($query) => $query->whereHas('competition', fn ($comp) => $comp->where('event_id', $activeEventId)))
            ->orderByRaw("CASE status WHEN 'live' THEN 0 WHEN 'break' THEN 1 ELSE 2 END")
            ->orderBy('starts_at')
            ->limit(6)
            ->get();

        $publishedEventsCount = Event::query()
            ->where('status', 'published')
            ->when($activeEventId !== null, fn ($query) => $query->whereKey($activeEventId))
            ->count();

        $competitionsCount = Competition::query()
            ->when($activeEventId !== null, fn ($query) => $query->where('event_id', $activeEventId))
            ->count();

        return response()->view('admin.dashboard', [
            'title' => 'Dashboard',
            'activeEvent' => $activeEvent,
            'pendingRegistrationsCount' => $pendingRegistrationsCount,
            'liveMatchesCount' => $liveMatchesCount,
            'publishedEventsCount' => $publishedEventsCount,
            'competitionsCount' => $competitionsCount,
            'pendingSubmissions' => $pendingSubmissions,
            'activeMatches' => $activeMatches,
        ]);
    }
}
