<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\Event;
use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\Player;
use App\Models\TeamCompetition;
use App\Support\StandingEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicCompetitionController extends Controller
{
    public function event(): View
    {
        $events = Event::where('status', 'published')
            ->with(['competitions.sport', 'competitions.teamCompetitions'])
            ->orderByDesc('starts_on')
            ->get();

        return view('public.event', ['title' => 'Event', 'events' => $events]);
    }

    public function eventRegistration(Event $event): View|RedirectResponse
    {
        abort_unless($event->status === 'published', 404);

        $competitions = $event->competitions()
            ->openForRegistration()
            ->with('sport')
            ->orderBy('registration_closes_at')
            ->get();

        if ($competitions->count() === 1) {
            return redirect()->route('public.registrations.create', $competitions->first());
        }

        return view('public.event-registration', [
            'title' => 'Pendaftaran Tim',
            'event' => $event,
            'competitions' => $competitions,
        ]);
    }

    public function eventPoster(Event $event): StreamedResponse
    {
        abort_unless($event->status === 'published' && $event->poster_path && Storage::disk('local')->exists($event->poster_path), 404);

        return Storage::disk('local')->response($event->poster_path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function matches(): View
    {
        $matches = MatchGame::with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderByDesc('starts_at')
            ->limit(100)
            ->get()
            ->groupBy(fn (MatchGame $match) => $match->starts_at?->format('Y-m-d') ?? 'unknown')
            ->map(fn ($group) => $group->map(fn (MatchGame $match) => $this->formatMatchCard($match)));

        return view('public.matches', ['title' => 'Pertandingan', 'matchesByDate' => $matches]);
    }

    public function live(): View
    {
        $matches = MatchGame::with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->where('status', 'live')
            ->where('is_result_confirmed', false)
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderBy('starts_at')
            ->get();

        return view('public.live', ['title' => 'Live', 'matches' => $matches]);
    }

    public function standings(): View
    {
        $competitions = Competition::with(['sport', 'event', 'groups.teamPlacements.teamCompetition.team'])
            ->whereHas('event', fn ($query) => $query->where('status', 'published'))
            ->orderByDesc('id')
            ->get();

        $engine = app(StandingEngine::class);
        $tables = $competitions->map(function (Competition $competition) use ($engine): array {
            $groups = $competition->groups;

            return [
                'competition' => $competition,
                'columns' => $engine->columnsFor($competition),
                'legend' => $engine->legendFor($competition),
                'tables' => $groups->isNotEmpty()
                    ? $groups->map(fn (CompetitionGroup $group) => ['group' => $group, 'rows' => $engine->tableRows($competition, $group->id)])
                    : collect([['group' => null, 'rows' => $engine->tableRows($competition)]]),
            ];
        });

        return view('public.standings', ['title' => 'Klasemen', 'tables' => $tables]);
    }

    public function statistics(): View
    {
        $matches = MatchGame::with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team'])
            ->where('is_result_confirmed', true)
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderByDesc('result_confirmed_at')
            ->limit(100)
            ->get();

        $totalGoals = $matches->sum(fn (MatchGame $match) => (int) $match->home_score + (int) $match->away_score);

        $events = MatchEvent::with(['competitionRoster.player', 'teamCompetition.team'])
            ->whereHas('match', fn ($query) => $query
                ->where('is_result_confirmed', true)
                ->whereHas('competition.event', fn ($eventQuery) => $eventQuery->where('status', 'published')))
            ->whereIn('event_type', ['goal', 'yellow_card', 'red_card'])
            ->get();

        $topScorers = $events->where('event_type', 'goal')
            ->filter(fn (MatchEvent $event) => $event->competitionRoster?->player !== null)
            ->groupBy('competition_roster_id')
            ->map(fn ($group) => [
                'player' => $group->first()->competitionRoster->player,
                'team' => $group->first()->teamCompetition?->team,
                'goals' => $group->count(),
            ])
            ->sortByDesc('goals')
            ->take(10)
            ->values();

        $topCards = $events->filter(fn (MatchEvent $event) => $event->competitionRoster?->player !== null)
            ->groupBy('competition_roster_id')
            ->map(fn ($group) => [
                'player' => $group->first()->competitionRoster->player,
                'team' => $group->first()->teamCompetition?->team,
                'yellow_cards' => $group->where('event_type', 'yellow_card')->count(),
                'red_cards' => $group->where('event_type', 'red_card')->count(),
            ])
            ->sortBy(fn (array $row) => -($row['yellow_cards'] + $row['red_cards']))
            ->take(10)
            ->values();

        return view('public.statistics', [
            'title' => 'Statistik',
            'matches' => $matches,
            'totalMatches' => $matches->count(),
            'totalGoals' => $totalGoals,
            'topScorers' => $topScorers,
            'topCards' => $topCards,
        ]);
    }

    public function bracket(): View
    {
        $competitions = Competition::with(['sport', 'event', 'stages'])
            ->whereHas('event', fn ($query) => $query->where('status', 'published'))
            ->orderByDesc('id')
            ->get();

        $brackets = $competitions->flatMap(function (Competition $competition) {
            $matches = MatchGame::with(['stage', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
                ->where('competition_id', $competition->id)
                ->whereNotNull('bracket_round')
                ->orderBy('bracket_round')
                ->orderBy('bracket_position')
                ->get();

            if ($matches->isEmpty()) {
                return [];
            }

            $timezone = $competition->event?->timezone ?: 'Asia/Jakarta';
            $timezoneSuffix = $timezone === 'Asia/Jakarta' ? 'WIB' : $timezone;
            $sourceLabels = $matches
                ->mapWithKeys(fn (MatchGame $match): array => [$match->id => $match->match_number ?: 'Pertandingan #'.$match->id])
                ->all();

            $slotLabels = [];
            foreach ($competition->stages as $stage) {
                $cfg = $stage->qualification_config;
                if (is_array($cfg) && is_array($cfg['slot_labels'] ?? null)) {
                    foreach ($cfg['slot_labels'] as $mId => $pair) {
                        if (is_array($pair) && isset($pair['home'], $pair['away'])) {
                            $slotLabels[(int) $mId] = ['home' => (string) $pair['home'], 'away' => (string) $pair['away']];
                        }
                    }
                }
            }

            $parent = [];
            $find = function (int $id) use (&$parent, &$find): int {
                if (! isset($parent[$id])) {
                    $parent[$id] = $id;
                }
                if ($parent[$id] !== $id) {
                    $parent[$id] = $find($parent[$id]);
                }

                return $parent[$id];
            };
            $union = function (int $a, int $b) use (&$parent, $find): void {
                $ra = $find($a);
                $rb = $find($b);
                if ($ra !== $rb) {
                    $parent[$rb] = $ra;
                }
            };

            $idSet = $matches->pluck('id')->flip();
            $firstByStage = [];
            foreach ($matches as $m) {
                $find($m->id);
                if ($m->source_home_match_id && $idSet->has($m->source_home_match_id)) {
                    $union($m->id, (int) $m->source_home_match_id);
                }
                if ($m->source_away_match_id && $idSet->has($m->source_away_match_id)) {
                    $union($m->id, (int) $m->source_away_match_id);
                }
                if (! isset($firstByStage[$m->stage_id])) {
                    $firstByStage[$m->stage_id] = $m->id;
                } else {
                    $union($firstByStage[$m->stage_id], $m->id);
                }
            }

            $placementMatches = MatchGame::with(['stage', 'homeTeam.team', 'awayTeam.team', 'venue.venue', 'sourceHomeMatch:id,match_number', 'sourceAwayMatch:id,match_number'])
                ->where('competition_id', $competition->id)
                ->where('status', '!=', 'cancelled')
                ->whereHas('stage', fn ($q) => $q->where('stage_type', 'placement'))
                ->orderBy('id')
                ->get();

            $trees = $matches->groupBy(fn (MatchGame $m): int => $find($m->id));
            $treeCount = $trees->count();

            return $trees
                ->map(function ($stageMatches) use ($competition, $timezone, $timezoneSuffix, $sourceLabels, $slotLabels, $placementMatches, $treeCount): array {
                    $sorted = $stageMatches->sortBy(fn (MatchGame $m): array => [$m->bracket_round, $m->bracket_position, $m->id])->values();
                    $treeMatchIds = $sorted->pluck('id')->all();

                    $thirdPlaceMatch = $placementMatches->first(
                        fn (MatchGame $pm): bool => in_array($pm->source_home_match_id, $treeMatchIds, true)
                            || in_array($pm->source_away_match_id, $treeMatchIds, true),
                    ) ?? ($treeCount === 1 ? $placementMatches->first() : null);

                    $rounds = $sorted->groupBy('bracket_round')
                        ->map(fn ($roundMatches, $round): array => [
                            'name' => $roundMatches->first()->round_name ?: 'Ronde '.$round,
                            'matches' => $roundMatches->values(),
                            'is_completed' => $roundMatches->isNotEmpty() && $roundMatches->every(fn (MatchGame $m): bool => $m->is_result_confirmed),
                        ])
                        ->values();

                    $final = $rounds->last()['matches']->first();
                    $champion = $final?->is_result_confirmed && $final->winner_team_competition_id !== null
                        ? ($final->winner_team_competition_id === $final->home_team_competition_id ? $final->homeTeam?->team?->name : $final->awayTeam?->team?->name)
                        : null;

                    $thirdPlaceWinner = $thirdPlaceMatch?->is_result_confirmed && $thirdPlaceMatch->winner_team_competition_id !== null
                        ? ($thirdPlaceMatch->winner_team_competition_id === $thirdPlaceMatch->home_team_competition_id ? $thirdPlaceMatch->homeTeam?->team?->name : $thirdPlaceMatch->awayTeam?->team?->name)
                        : null;

                    return [
                        'competition' => $competition,
                        'stage' => $sorted->first()->stage,
                        'rounds' => $rounds,
                        'source_labels' => $sourceLabels,
                        'slot_labels' => $slotLabels,
                        'champion' => $champion,
                        'third_place_match' => $thirdPlaceMatch,
                        'third_place_winner' => $thirdPlaceWinner,
                        'timezone' => $timezone,
                        'timezone_suffix' => $timezoneSuffix,
                    ];
                })
                ->values();
        })->values();

        return view('public.bracket', ['title' => 'Bracket', 'brackets' => $brackets]);
    }

    public function match(int $id): Response
    {
        abort(404);
    }

    public function team(int $id): Response
    {
        abort(404);
    }

    public function player(int $id): Response
    {
        abort(404);
    }

    public function matchDetail(MatchGame $match): View
    {
        abort_unless($match->competition()->first()?->event()->where('status', 'published')->exists(), 404);

        $match->load([
            'competition.event', 'competition.sport', 'stage', 'group',
            'homeTeam.team', 'awayTeam.team', 'venue.venue', 'sets',
            'events.teamCompetition.team', 'events.competitionRoster.player',
            'events.relatedRoster.player',
        ]);

        $lineups = $match->events->isEmpty()
            ? collect()
            : $match->events->sortByDesc('occurred_at')->take(20);

        return view('public.match-detail', [
            'title' => 'Detail Pertandingan',
            'match' => $match,
            'timeline' => $lineups,
        ]);
    }

    public function teamLogo(TeamCompetition $team): StreamedResponse
    {
        abort_unless(in_array($team->status, ['approved', 'active'], true)
            && $team->competition()->whereHas('event', fn ($query) => $query->where('status', 'published'))->exists(), 404);
        $path = $team->team->logo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function teamDetail(TeamCompetition $team): View
    {
        abort_unless($team->competition()->first()?->event()->where('status', 'published')->exists(), 404);

        $team->load(['team', 'competition.event', 'competition.sport']);
        $rosters = $team->rosters()
            ->with('player')
            ->whereIn('status', ['approved', 'active'])
            ->orderBy('jersey_number')
            ->get();

        $matches = MatchGame::with(['homeTeam.team', 'awayTeam.team', 'competition.event'])
            ->where('competition_id', $team->competition_id)
            ->where(function ($query) use ($team): void {
                $query->where('home_team_competition_id', $team->id)
                    ->orWhere('away_team_competition_id', $team->id);
            })
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        return view('public.team-detail', [
            'title' => $team->team->name,
            'team' => $team,
            'rosters' => $rosters,
            'matches' => $matches,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMatchCard(MatchGame $match): array
    {
        $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';

        return [
            'url' => route('public.matches.show', $match),
            'home' => $this->formatTeam($match->homeTeam, 'TBD'),
            'away' => $this->formatTeam($match->awayTeam, 'TBD'),
            'sport' => $match->competition->sport->name,
            'time' => $match->starts_at ? $match->starts_at->timezone($tz)->format('H:i') : '—',
            'score' => $match->is_result_confirmed
                ? [(int) $match->home_score, (int) $match->away_score]
                : null,
            'penalty_score' => $match->is_result_confirmed && $match->hasPenaltyShootout()
                ? [(int) $match->home_penalty_score, (int) $match->away_penalty_score]
                : null,
            'status' => $match->is_result_confirmed ? 'finished' : $match->status,
        ];
    }

    /**
     * @return array{name: string, initials: string, logo: ?string}
     */
    private function formatTeam(?TeamCompetition $teamCompetition, string $fallbackName): array
    {
        $team = $teamCompetition?->team;
        $name = $team?->name ?? $fallbackName;
        $initials = $team?->short_name
            ? mb_strtoupper(mb_substr($team->short_name, 0, 3))
            : mb_strtoupper(mb_substr($name, 0, 2));

        return [
            'name' => $name,
            'initials' => $initials,
            'logo' => ($teamCompetition && $team?->logo_path)
                ? route('public.teams.logo', $teamCompetition)
                : null,
        ];
    }

    public function playerDetail(Player $player): View
    {
        $rosters = $player->competitionRosters()
            ->with(['teamCompetition.team', 'competition.event'])
            ->whereIn('status', ['approved', 'active'])
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->get();

        abort_if($rosters->isEmpty(), 404);

        $events = MatchEvent::with(['match.competition.event', 'teamCompetition.team'])
            ->whereIn('competition_roster_id', $rosters->pluck('id'))
            ->orderByDesc('occurred_at')
            ->limit(50)
            ->get();

        return view('public.player-detail', [
            'title' => $player->full_name,
            'player' => $player,
            'rosters' => $rosters,
            'events' => $events,
        ]);
    }

    public function liveScore(): JsonResponse
    {
        $matches = MatchGame::with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderByDesc('starts_at')
            ->get();

        return response()->json(['matches' => $matches])->setStatusCode(200, 'OK')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function livePayload(): JsonResponse
    {
        $matches = MatchGame::with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->where('status', 'live')
            ->where('is_result_confirmed', false)
            ->whereHas('competition.event', fn ($query) => $query->where('status', 'published'))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (MatchGame $match) => [
                'id' => $match->id,
                'status' => $match->status,
                'home_team' => $match->homeTeam?->team?->name,
                'away_team' => $match->awayTeam?->team?->name,
                'home_score' => $match->home_score ?? 0,
                'away_score' => $match->away_score ?? 0,
                'sport' => $match->competition->sport->name,
                'venue' => $match->venue?->venue?->name,
                'updated_at' => $match->updated_at?->toIso8601String(),
                'detail_url' => route('public.matches.show', $match),
            ]);

        return response()->json([
            'matches' => $matches,
            'server_time' => now()->toIso8601String(),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
