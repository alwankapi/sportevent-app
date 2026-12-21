<?php

namespace App\Support;

use App\Models\MatchEvent;
use App\Models\MatchGame;
use App\Models\MatchLineup;
use App\Models\MatchLineupPlayer;
use App\Models\MatchTeamDetail;
use App\Models\MatchTeamStaff;
use App\Models\TeamCompetition;
use Illuminate\Support\Collection;

class MatchSummarySnapshotBuilder
{
    private const OFFICIAL_ROLES = [
        'Wasit', 'Asisten Wasit 1', 'Asisten Wasit 2', 'Wasit Cadangan',
        'Penilai Wasit', 'Match Commissioner', 'General Coordinator', 'Media Officer',
    ];

    public const SHORT_ROLES = ['Match Commissioner' => 'Match Comm...', 'General Coordinator' => 'General Coord...'];

    /**
     * Reserve standard positions before filling vacant slots with custom roles.
     *
     * @param  list<array{role: string, name: string, organization?: string|null}>  $officials
     * @return list<array{role: string, name: string, organization?: string|null}>
     */
    public static function officialRows(array $officials): array
    {
        $slots = [];
        $others = [];
        $roles = array_map('mb_strtolower', self::OFFICIAL_ROLES);
        foreach ($officials as $official) {
            if (blank($official['name'])) {
                continue;
            }
            $role = array_search($official['role'], self::SHORT_ROLES, true) ?: $official['role'];
            $index = array_search(mb_strtolower($role), $roles, true);
            if ($index === false || isset($slots[$index])) {
                $others[] = $official;
            } else {
                $slots[$index] = $official;
            }
        }

        $rows = [];
        foreach (self::OFFICIAL_ROLES as $index => $role) {
            $rows[] = $slots[$index] ?? array_shift($others) ?? ['role' => $role, 'name' => '', 'organization' => ''];
        }

        return [...$rows, ...$others];
    }

    /**
     * @return array<string, mixed>
     */
    public function build(MatchGame $match): array
    {
        $match->load([
            'competition.event',
            'competition.sport',
            'ruleSet',
            'homeTeam.team',
            'awayTeam.team',
            'venue.venue',
            'periods',
            'teamDetails',
            'officials',
            'teamStaff',
            'lineups.players',
            'events',
        ]);

        $timezone = $match->competition->event->timezone ?: 'Asia/Jakarta';
        $activeEvents = $match->events
            ->filter(fn (MatchEvent $event): bool => $event->voided_at === null)
            ->sortBy([
                ['period_number', 'asc'],
                ['clock_minute', 'asc'],
                ['stoppage_minute', 'asc'],
                ['occurred_at', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $homeDetail = $match->teamDetails->firstWhere('team_competition_id', $match->home_team_competition_id);
        $awayDetail = $match->teamDetails->firstWhere('team_competition_id', $match->away_team_competition_id);
        $homeLineup = $match->lineups->firstWhere('team_competition_id', $match->home_team_competition_id);
        $awayLineup = $match->lineups->firstWhere('team_competition_id', $match->away_team_competition_id);

        [$homeStarters, $homeSubs] = $this->splitPlayers($homeLineup, $activeEvents);
        [$awayStarters, $awaySubs] = $this->splitPlayers($awayLineup, $activeEvents);
        $starterCount = max(count($homeStarters), count($awayStarters));

        $homePlayers = array_merge(array_pad($homeStarters, $starterCount, []), $homeSubs);
        $awayPlayers = array_merge(array_pad($awayStarters, $starterCount, []), $awaySubs);

        return [
            'competition' => $match->competition->name,
            'match_number' => $match->match_number ?? '',
            'date' => $match->starts_at?->copy()->timezone($timezone)->format('d-m-Y (H:i)') ?? '',
            'duration' => $this->resolveDuration($match),
            'home_score' => $match->home_score !== null ? (string) $match->home_score : '',
            'away_score' => $match->away_score !== null ? (string) $match->away_score : '',
            'periods' => $this->buildPeriodScores($match, $activeEvents),
            'venue' => $match->venue?->venue?->name ?? '',
            'weather' => $match->weather ?? '',
            'temperature' => $match->temperature_c !== null ? rtrim(rtrim((string) $match->temperature_c, '0'), '.').' C' : '',
            'attendance' => $match->attendance !== null ? (string) $match->attendance : '',
            'starter_count' => $starterCount,
            'teams' => [
                $this->buildTeam($match, $match->homeTeam, $homeDetail, $homePlayers),
                $this->buildTeam($match, $match->awayTeam, $awayDetail, $awayPlayers),
            ],
            'officials' => $match->officials->map(fn ($official): array => [
                'role' => $official->role,
                'name' => $official->name,
                'organization' => $official->organization ?? '',
            ])->values()->all(),
        ];
    }

    private function resolveDuration(MatchGame $match): string
    {
        $config = $match->ruleSet?->sport_config ?? [];
        $periods = (int) ($config['periods'] ?? 0);
        $periodMinutes = (int) ($config['period_minutes'] ?? 0);

        if ($periods > 0 && $periodMinutes > 0) {
            $extraPeriods = $match->periods->where('period_number', '>', $periods)->count();

            return (string) ($periods * $periodMinutes + $extraPeriods * ($match->extraTimeMinutes() ?? 0));
        }

        return '';
    }

    /**
     * @param  Collection<int, MatchEvent>  $activeEvents
     * @return array<int, array{0: string, 1: string}>
     */
    private function buildPeriodScores(MatchGame $match, Collection $activeEvents): array
    {
        $goalEvents = $activeEvents->where('event_type', 'goal');
        $recordedPeriods = $match->periods->pluck('period_number')->all();

        $periodRow = function (array $periodNumbers) use ($match, $goalEvents, $recordedPeriods): array {
            $hasPeriod = array_intersect($periodNumbers, $recordedPeriods) !== []
                || $goalEvents->contains(fn (MatchEvent $event): bool => in_array($event->period_number, $periodNumbers, true));

            if (! $hasPeriod) {
                return ['', ''];
            }

            $home = 0;
            $away = 0;
            foreach ($goalEvents as $event) {
                if (! in_array($event->period_number, $periodNumbers, true)) {
                    continue;
                }
                $isOwnGoal = (bool) ($event->event_data['own_goal'] ?? false);
                $scoredForHome = $event->team_competition_id === $match->home_team_competition_id ? ! $isOwnGoal : $isOwnGoal;
                if ($scoredForHome) {
                    $home++;
                } else {
                    $away++;
                }
            }

            return [(string) $home, (string) $away];
        };

        $normalPeriods = (int) ($match->ruleSet?->sport_config['periods'] ?? 2);

        return [
            $periodRow([1]),
            $periodRow($normalPeriods > 1 ? range(2, $normalPeriods) : []),
            $periodRow([$normalPeriods + 1, $normalPeriods + 2]),
            $match->hasPenaltyShootout()
                ? [(string) $match->home_penalty_score, (string) $match->away_penalty_score]
                : ['', ''],
        ];
    }

    /**
     * @param  Collection<int, MatchEvent>  $activeEvents
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function splitPlayers(?MatchLineup $lineup, Collection $activeEvents): array
    {
        if (! $lineup) {
            return [[], []];
        }

        $starters = [];
        $subs = [];

        $sorted = $lineup->players->sortBy([
            ['is_starter', 'desc'],
            ['sequence_number', 'asc'],
            ['id', 'asc'],
        ]);

        foreach ($sorted as $lineupPlayer) {
            $row = $this->buildPlayerRow($lineupPlayer, $activeEvents);
            if ($lineupPlayer->is_starter) {
                $starters[] = $row;
            } else {
                $subs[] = $row;
            }
        }

        return [$starters, $subs];
    }

    /**
     * @param  Collection<int, MatchEvent>  $activeEvents
     * @return array<string, mixed>
     */
    private function buildPlayerRow(MatchLineupPlayer $lineupPlayer, Collection $activeEvents): array
    {
        $rosterId = $lineupPlayer->competition_roster_id;

        $goals = [];
        $yellow = [];
        $red = [];
        $substitutions = [];

        foreach ($activeEvents as $event) {
            $minute = $this->formatMinute($event);
            if ($minute === '') {
                continue;
            }

            if ($event->event_type === 'goal' && $event->competition_roster_id === $rosterId) {
                $goals[] = $minute;
            } elseif ($event->event_type === 'yellow_card' && $event->competition_roster_id === $rosterId) {
                $yellow[] = $minute;
            } elseif ($event->event_type === 'red_card' && $event->competition_roster_id === $rosterId) {
                $red[] = $minute;
            } elseif ($event->event_type === 'substitution' && ($event->competition_roster_id === $rosterId || $event->related_roster_id === $rosterId)) {
                $substitutions[] = $minute;
            }
        }

        return [
            'number' => $lineupPlayer->jersey_number_snapshot ?? '',
            'position' => $this->abbreviatePosition($lineupPlayer->position_snapshot),
            'name' => $lineupPlayer->full_name_snapshot,
            'captain' => (bool) ($lineupPlayer->is_captain || $lineupPlayer->lineup_role === 'captain'),
            'goals' => implode(', ', $goals),
            'yellow' => implode(', ', $yellow),
            'red' => implode(', ', $red),
            'substitutions' => implode(', ', $substitutions),
        ];
    }

    private function formatMinute(MatchEvent $event): string
    {
        if (($event->event_data['is_halftime'] ?? false) === true || ($event->event_data['minute_label'] ?? null) === 'HT') {
            return 'HT';
        }

        if ($event->clock_minute === null) {
            return '';
        }

        if ($event->stoppage_minute !== null && $event->stoppage_minute > 0) {
            return $event->clock_minute.'+'.$event->stoppage_minute;
        }

        return (string) $event->clock_minute;
    }

    private function abbreviatePosition(?string $position): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $position) ?? '');
        if ($clean === '') {
            return '';
        }

        $lower = mb_strtolower($clean);

        $exactMap = [
            'pg' => 'PG',
            'gk' => 'PG',
            'kiper' => 'PG',
            'penjaga gawang' => 'PG',
            'goalkeeper' => 'PG',
            'keeper' => 'PG',
            'bk' => 'BK',
            'bek' => 'BK',
            'belakang' => 'BK',
            'pemain belakang' => 'BK',
            'df' => 'BK',
            'def' => 'BK',
            'defender' => 'BK',
            'tg' => 'TG',
            'tengah' => 'TG',
            'pemain tengah' => 'TG',
            'gelandang' => 'TG',
            'mf' => 'TG',
            'mid' => 'TG',
            'midfielder' => 'TG',
            'dp' => 'DP',
            'depan' => 'DP',
            'pemain depan' => 'DP',
            'penyerang' => 'DP',
            'fw' => 'DP',
            'fwd' => 'DP',
            'forward' => 'DP',
            'striker' => 'DP',
            'anchor' => 'ANC',
            'anc' => 'ANC',
            'flank' => 'FLK',
            'flk' => 'FLK',
            'pivot' => 'PVT',
            'pvt' => 'PVT',
        ];

        if (isset($exactMap[$lower])) {
            return $exactMap[$lower];
        }

        if (str_contains($lower, 'kiper') || str_contains($lower, 'gawang') || str_contains($lower, 'keeper')) {
            return 'PG';
        }
        if (str_contains($lower, 'bek') || str_contains($lower, 'belakang') || str_contains($lower, 'defend')) {
            return 'BK';
        }
        if (str_contains($lower, 'gelandang') || str_contains($lower, 'tengah') || str_contains($lower, 'midfield')) {
            return 'TG';
        }
        if (str_contains($lower, 'penyerang') || str_contains($lower, 'depan') || str_contains($lower, 'strik') || str_contains($lower, 'forward') || str_contains($lower, 'sayap') || str_contains($lower, 'wing')) {
            return 'DP';
        }
        if (str_contains($lower, 'anchor')) {
            return 'ANC';
        }
        if (str_contains($lower, 'flank')) {
            return 'FLK';
        }
        if (str_contains($lower, 'pivot')) {
            return 'PVT';
        }

        if (mb_strlen($clean) <= 3) {
            return mb_strtoupper($clean);
        }

        $words = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) >= 2) {
            $initials = '';
            foreach (array_slice($words, 0, 3) as $word) {
                $initials .= mb_substr($word, 0, 1);
            }

            return mb_strtoupper($initials);
        }

        return mb_strtoupper(mb_substr($clean, 0, 3));
    }

    /**
     * @param  array<int, array<string, mixed>>  $players
     * @return array<string, mixed>
     */
    private function buildTeam(
        MatchGame $match,
        ?TeamCompetition $teamCompetition,
        ?MatchTeamDetail $teamDetail,
        array $players,
    ): array {
        $teamStaff = $match->teamStaff
            ->where('team_competition_id', $teamCompetition?->id ?? 0)
            ->values();

        return [
            'name' => $teamCompetition?->team?->name ?? '',
            'shirt' => $teamDetail?->shirt_color ?? '',
            'shorts' => $teamDetail?->shorts_color ?? '',
            'socks' => $teamDetail?->socks_color ?? '',
            'players' => $players,
            'staff' => $this->mapStaffSlots($teamStaff),
        ];
    }

    /**
     * @param  Collection<int, MatchTeamStaff>  $teamStaff
     * @return array<int, array{role: string, name: string}>
     */
    private function mapStaffSlots(Collection $teamStaff): array
    {
        $coach = $teamStaff->first(fn (MatchTeamStaff $s): bool => (bool) preg_match('/pelatih kepala|head[ _]coach/i', $s->role))
            ?? $teamStaff->first(fn (MatchTeamStaff $s): bool => (bool) preg_match('/^(pelatih|coach)/i', $s->role));
        $manager = $teamStaff->first(fn (MatchTeamStaff $s): bool => $s !== $coach && preg_match('/mana[gj]er/i', $s->role))
            ?? $teamStaff->first(fn (MatchTeamStaff $s): bool => $s !== $coach && preg_match('/asisten|assistant|official|ofisial/i', $s->role));

        if (! $coach) {
            $coach = $teamStaff->first(fn (MatchTeamStaff $s): bool => $s->id !== $manager?->id);
        }
        if (! $manager) {
            $manager = $teamStaff->first(fn (MatchTeamStaff $s): bool => $s->id !== $coach?->id);
        }

        return [
            ['role' => $coach?->role ?? 'Pelatih Kepala', 'name' => $coach?->name ?? ''],
            ['role' => $manager?->role ?? 'Manager/Asisten/Official', 'name' => $manager?->name ?? ''],
            ...$teamStaff->reject(fn (MatchTeamStaff $staff): bool => $staff === $coach || $staff === $manager)
                ->map(fn (MatchTeamStaff $staff): array => $staff->only(['role', 'name']))->all(),
        ];
    }
}
