<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Event;
use App\Models\MatchGame;
use App\Models\TeamCompetition;
use App\Support\RegistrationStatus;
use App\Support\StandingEngine;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicHomeController extends Controller
{
    public function __invoke(StandingEngine $standingEngine): View
    {
        $openRegistrations = Competition::query()
            ->with(['event', 'sport'])
            ->openForRegistration()
            ->orderBy('registration_closes_at')
            ->limit(10)
            ->get();

        $liveRecord = MatchGame::query()
            ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->where('status', 'live')
            ->where('is_result_confirmed', false)
            ->whereHas('competition', fn ($competition) => $competition->publiclyVisible())
            ->orderBy('starts_at')
            ->first();

        $featuredEvents = Event::query()
            ->where('status', 'published')
            ->with(['competitions' => fn ($query) => $query->chaperone()->publiclyVisible(), 'competitions.sport'])
            ->orderByDesc('starts_on')
            ->limit(8)
            ->get()
            ->map(fn (Event $event): array => $this->formatFeaturedEvent($event))
            ->all();

        $upcoming = MatchGame::query()
            ->with(['competition.event', 'competition.sport', 'homeTeam.team', 'awayTeam.team', 'venue.venue'])
            ->where('status', 'scheduled')
            ->whereNotNull('home_team_competition_id')
            ->whereNotNull('away_team_competition_id')
            ->whereHas('competition', fn ($competition) => $competition->publiclyVisible())
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '>=', now()->startOfDay());
            })
            ->orderByRaw('CASE WHEN starts_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('starts_at')
            ->limit(6)
            ->get()
            ->map(fn (MatchGame $match): array => $this->formatFixtureCard($match))
            ->all();

        $featuredStandings = $this->resolveFeaturedStandings($standingEngine);

        return view('public.home', [
            'title' => 'Beranda',
            'liveMatch' => $liveRecord ? $this->formatLiveMatch($liveRecord) : null,
            'featuredEvents' => $featuredEvents,
            'upcoming' => $upcoming,
            'standings' => $featuredStandings['rows'],
            'standingsColumns' => $featuredStandings['columns'],
            'standingsLegend' => $featuredStandings['legend'],
            'openRegistrations' => $openRegistrations,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFeaturedEvent(Event $event): array
    {
        $sports = $event->competitions
            ->map(fn (Competition $competition): ?string => $competition->sport?->name)
            ->filter()
            ->unique()
            ->values();

        $dateRange = null;
        if ($event->starts_on && $event->ends_on) {
            $dateRange = $event->starts_on->format('d/m/Y').' – '.$event->ends_on->format('d/m/Y');
        } elseif ($event->starts_on) {
            $dateRange = $event->starts_on->format('d/m/Y');
        }

        $status = $event->registrationStatus();

        return [
            'url' => $status === RegistrationStatus::Open ? route('public.events.registration', $event) : null,
            'poster' => ($event->poster_path && Storage::disk('local')->exists($event->poster_path))
                ? route('public.events.poster', $event)
                : null,
            'sport_icon' => $event->competitions->contains('sport.code', 'football') ? 'soccer-ball' : 'whistle',
            'sport' => $sports->isNotEmpty() ? $sports->take(2)->implode(', ') : 'Olahraga',
            'name' => $event->name,
            'registration_status' => $status,
            'location' => $event->location,
            'dates' => $dateRange,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLiveMatch(MatchGame $match): array
    {
        $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';
        $metaParts = collect([
            $match->competition->event->name,
            $match->competition->name,
            $match->venue?->venue?->name,
        ])->filter();

        return [
            'home' => $this->formatTeam($match->homeTeam, 'Tim Kandang'),
            'away' => $this->formatTeam($match->awayTeam, 'Tim Tandang'),
            'status' => $match->status,
            'score' => [(int) ($match->home_score ?? 0), (int) ($match->away_score ?? 0)],
            'penalty_score' => $match->hasPenaltyShootout()
                ? [(int) $match->home_penalty_score, (int) $match->away_penalty_score]
                : null,
            'meta' => $metaParts->implode(' · '),
            'updated_at' => $match->updated_at?->timezone($tz)->format('H:i').' WIB',
            'url' => route('public.matches.show', $match),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatFixtureCard(MatchGame $match): array
    {
        $tz = $match->competition->event->timezone ?: 'Asia/Jakarta';

        return [
            'url' => route('public.matches.show', $match),
            'event' => $match->competition->event->name,
            'competition' => $match->competition->name,
            'sport' => $match->competition->sport->name,
            'status' => $match->status,
            'home' => $this->formatTeam($match->homeTeam, 'TBA'),
            'away' => $this->formatTeam($match->awayTeam, 'TBA'),
            'date' => $match->starts_at
                ? $match->starts_at->timezone($tz)->locale('id')->translatedFormat('d M Y')
                : 'Jadwal menyusul',
            'time' => $match->starts_at
                ? $match->starts_at->timezone($tz)->format('H:i')
                : null,
            'timezone' => $tz === 'Asia/Jakarta' ? 'WIB' : $tz,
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

    /**
     * @return array{rows: array<int, array<string, int|string|float|null>>, columns: array<int, array{0: string, 1: string}>|null, legend: ?string}
     */
    private function resolveFeaturedStandings(StandingEngine $standingEngine): array
    {
        $competition = Competition::query()
            ->with(['sport', 'groups', 'teamCompetitions'])
            ->publiclyVisible()
            ->whereHas('teamCompetitions')
            ->orderByDesc('id')
            ->first();

        if (! $competition) {
            return [
                'rows' => [],
                'columns' => null,
                'legend' => null,
            ];
        }

        $groupId = $competition->groups->first()?->id;

        return [
            'rows' => $standingEngine->tableRows($competition, $groupId, 8),
            'columns' => $standingEngine->columnsFor($competition),
            'legend' => $standingEngine->legendFor($competition),
        ];
    }
}
