<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionGroup;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\MatchGame;
use App\Models\TeamCompetition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BracketEngine
{
    /**
     * @var array<int, int>
     */
    public const SUPPORTED_BRACKET_SIZES = [2, 4, 8, 16, 32, 64, 128];

    public const QUALIFIER_CHOICES = [1, 3, ...self::SUPPORTED_BRACKET_SIZES];

    public static function sizeLabel(): string
    {
        return implode(', ', array_slice(self::SUPPORTED_BRACKET_SIZES, 0, -1)).', atau '.max(self::SUPPORTED_BRACKET_SIZES);
    }

    public function __construct(private readonly StandingEngine $standingEngine) {}

    /**
     * @param  array<int, int|string>  $teamIds
     * @return array<int, MatchGame>
     */
    public function generate(Competition $competition, CompetitionStage $stage, array $teamIds): array
    {
        $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
        $count = count($teamIds);

        if (! in_array($count, self::SUPPORTED_BRACKET_SIZES, true)) {
            throw ValidationException::withMessages(['teams' => 'Bracket single elimination membutuhkan '.self::sizeLabel().' tim.']);
        }

        $validTeamIds = TeamCompetition::where('competition_id', $competition->id)
            ->whereIn('id', $teamIds)
            ->whereIn('status', ['approved', 'active'])
            ->pluck('id')
            ->all();

        if (count($validTeamIds) !== $count) {
            throw ValidationException::withMessages(['teams' => 'Semua tim harus aktif atau disetujui dan terdaftar pada kompetisi yang sama.']);
        }

        $ruleSet = $this->resolveActiveRuleSet($competition);

        return DB::transaction(function () use ($competition, $stage, $teamIds, $ruleSet): array {
            $this->assertStageHasNoBracket($competition, $stage);
            $ordered = $this->seedOrder($teamIds);

            return $this->persistBracketTree($competition, $stage, $ruleSet->id, $ordered)['first_round'];
        });
    }

    /**
     * Build single-elimination knockout bracket automatically from a group or league stage's confirmed standings.
     *
     * @param  array{starts_at: CarbonImmutable, duration_minutes: int, interval_minutes: int, competition_venue_id: ?int, conflict_checker?: callable(array<string, mixed>): void}|null  $scheduleOptions
     * @return array{first_round_matches: array<int, MatchGame>, all_matches: array<int, MatchGame>, qualified_count: int, wildcard_count: int}
     */
    public function generateFromStandings(
        Competition $competition,
        CompetitionStage $sourceStage,
        CompetitionStage $targetStage,
        int $qualifiersPerGroup,
        bool $allowWildcards = false,
        string $pairingMode = 'cross_group',
        ?array $scheduleOptions = null,
        ?int $createdBy = null,
    ): array {
        if ($sourceStage->competition_id !== $competition->id || $sourceStage->stage_type === 'knockout') {
            throw ValidationException::withMessages(['source_stage_id' => 'Tahap sumber klasemen harus berasal dari kompetisi yang sama dan bukan tahap knockout.']);
        }

        if ($targetStage->competition_id !== $competition->id || $targetStage->stage_type !== 'knockout') {
            throw ValidationException::withMessages(['stage_id' => 'Tahap tujuan harus bertipe knockout pada kompetisi yang sama.']);
        }

        if (! in_array($pairingMode, ['cross_group', 'overall_seed'], true)) {
            throw ValidationException::withMessages(['pairing_mode' => 'Skema pemasangan bracket tidak dikenali.']);
        }

        $ruleSet = $this->resolveActiveRuleSet($competition);

        return DB::transaction(function () use (
            $competition,
            $sourceStage,
            $targetStage,
            $qualifiersPerGroup,
            $allowWildcards,
            $pairingMode,
            $scheduleOptions,
            $createdBy,
            $ruleSet,
        ): array {
            $this->assertStageHasNoBracket($competition, $targetStage);

            MatchGame::where('competition_id', $competition->id)
                ->where('stage_id', $sourceStage->id)
                ->lockForUpdate()
                ->get(['id']);

            $context = $this->loadSourceStageContext($competition, $sourceStage, $ruleSet);

            if ($context['total_matches'] === 0) {
                throw ValidationException::withMessages([
                    'source_stage_id' => 'Tahap '.$sourceStage->name.' belum memiliki pertandingan terjadwal.',
                ]);
            }

            if ($context['pending_matches'] > 0) {
                throw ValidationException::withMessages([
                    'source_stage_id' => 'Masih ada '.$context['pending_matches'].' pertandingan pada '.$sourceStage->name.' yang hasilnya belum dikunci.',
                ]);
            }

            if ($context['unplayed_groups'] !== []) {
                throw ValidationException::withMessages([
                    'source_stage_id' => 'Grup '.implode(', ', $context['unplayed_groups']).' belum memiliki hasil pertandingan yang dikunci.',
                ]);
            }

            $plan = $this->evaluatePlanFromContext($competition, $context, $qualifiersPerGroup, $allowWildcards, $pairingMode);

            if (! $plan['valid']) {
                throw ValidationException::withMessages([
                    'qualifiers_per_group' => $plan['error'] ?? 'Konfigurasi kelolosan tim ke bracket tidak valid.',
                ]);
            }

            $orderedTeamIds = [];
            foreach ($plan['resolved_pairings'] as $pair) {
                $orderedTeamIds[] = $pair['home']['team_competition_id'];
                $orderedTeamIds[] = $pair['away']['team_competition_id'];
            }

            $created = $this->persistBracketTree(
                $competition,
                $targetStage,
                $ruleSet->id,
                $orderedTeamIds,
                $scheduleOptions,
                $createdBy,
            );

            return [
                'first_round_matches' => $created['first_round'],
                'all_matches' => $created['all'],
                'qualified_count' => (int) $plan['target_size'],
                'wildcard_count' => (int) $plan['wildcard_count'],
            ];
        });
    }

    /**
     * Build precomputed qualification options and previews for all non-knockout stages of a competition.
     *
     * @return array{
     *   stages: array<int, array<string, mixed>>,
     *   default_source_stage_id: ?int
     * }
     */
    public function buildStandingsQualificationCatalog(Competition $competition): array
    {
        $competition->loadMissing(['stages.groups', 'teamCompetitions.team', 'sport', 'ruleSets']);

        $activeRule = $competition->ruleSets
            ->where('status', 'active')
            ->sortByDesc('version')
            ->first();

        $sourceStages = $competition->stages
            ->where('stage_type', '!=', 'knockout')
            ->values();

        if ($sourceStages->isEmpty()) {
            return [
                'stages' => [],
                'default_source_stage_id' => null,
            ];
        }

        $stageCatalog = [];
        $preferredStageId = null;

        foreach ($sourceStages as $stage) {
            $context = $this->loadSourceStageContext($competition, $stage, $activeRule);
            $hasMultiGroups = $context['has_multi_groups'];
            $quotaChoices = $hasMultiGroups ? [1, 2, 3, 4] : self::SUPPORTED_BRACKET_SIZES;
            $pairingModes = $hasMultiGroups ? ['cross_group', 'overall_seed'] : ['overall_seed'];

            $plans = [];
            foreach ($quotaChoices as $quota) {
                foreach ([false, true] as $wild) {
                    foreach (['cross_group', 'overall_seed'] as $mode) {
                        $effectiveMode = in_array($mode, $pairingModes, true) ? $mode : 'overall_seed';
                        $evaluated = $this->evaluatePlanFromContext($competition, $context, $quota, $wild, $effectiveMode);
                        unset($evaluated['resolved_pairings']);
                        $plans[$quota.'_'.($wild ? '1' : '0').'_'.$mode] = $evaluated;
                    }
                }
            }

            [$defaultQuota, $defaultWildcards] = $this->pickDefaultQuota($quotaChoices, $plans, $hasMultiGroups);
            $defaultMode = $hasMultiGroups ? 'cross_group' : 'overall_seed';

            if ($preferredStageId === null && $context['is_complete']) {
                $preferredStageId = $stage->id;
            }

            $stageCatalog[] = [
                'id' => $stage->id,
                'name' => $stage->name,
                'stage_type' => $stage->stage_type,
                'group_count' => $context['group_count'],
                'has_groups' => $context['has_groups'],
                'has_multi_groups' => $hasMultiGroups,
                'total_matches' => $context['total_matches'],
                'confirmed_matches' => $context['confirmed_matches'],
                'pending_matches' => $context['pending_matches'],
                'unplayed_groups' => $context['unplayed_groups'],
                'is_complete' => $context['is_complete'],
                'quota_choices' => $quotaChoices,
                'default_quota' => $defaultQuota,
                'default_wildcards' => $defaultWildcards,
                'default_pairing_mode' => $defaultMode,
                'plans' => $plans,
            ];
        }

        return [
            'stages' => $stageCatalog,
            'default_source_stage_id' => $preferredStageId ?? ($stageCatalog[0]['id'] ?? null),
        ];
    }

    public function advance(MatchGame $match): void
    {
        if (! $match->is_result_confirmed) {
            return;
        }

        if ($match->winner_team_competition_id !== null) {
            $loserId = $match->winner_team_competition_id === $match->home_team_competition_id
                ? $match->away_team_competition_id
                : $match->home_team_competition_id;

            $downstreamMatches = MatchGame::with('stage')
                ->where('source_home_match_id', $match->id)
                ->orWhere('source_away_match_id', $match->id)
                ->get();

            foreach ($downstreamMatches as $downstream) {
                if ($downstream->is_result_confirmed) {
                    continue;
                }

                $participantId = $downstream->stage?->stage_type === 'placement'
                    ? $loserId
                    : $match->winner_team_competition_id;

                if ($downstream->source_home_match_id === $match->id) {
                    $downstream->home_team_competition_id = $participantId;
                }

                if ($downstream->source_away_match_id === $match->id) {
                    $downstream->away_team_competition_id = $participantId;
                }

                $downstream->save();
            }
        }

        $this->syncStageLifecycle($match);
    }

    public function rebuild(MatchGame $match): void
    {
        $downstreamMatches = MatchGame::with('stage')
            ->where('source_home_match_id', $match->id)
            ->orWhere('source_away_match_id', $match->id)
            ->lockForUpdate()->get();

        foreach ($downstreamMatches as $downstream) {
            $isPlacement = $downstream->stage?->stage_type === 'placement';
            $resolveParticipant = static function (?MatchGame $source) use ($isPlacement): ?int {
                if (! $source || ! $source->is_result_confirmed || $source->winner_team_competition_id === null) {
                    return null;
                }

                if (! $isPlacement) {
                    return $source->winner_team_competition_id;
                }

                return $source->winner_team_competition_id === $source->home_team_competition_id
                    ? $source->away_team_competition_id
                    : $source->home_team_competition_id;
            };

            $homeParticipant = $downstream->source_home_match_id
                ? $resolveParticipant($downstream->sourceHomeMatch()->first())
                : $downstream->home_team_competition_id;
            $awayParticipant = $downstream->source_away_match_id
                ? $resolveParticipant($downstream->sourceAwayMatch()->first())
                : $downstream->away_team_competition_id;
            if ($homeParticipant === $downstream->home_team_competition_id
                && $awayParticipant === $downstream->away_team_competition_id) {
                continue;
            }
            if ($downstream->is_result_confirmed
                || in_array($downstream->status, ['live', 'finished'], true)
                || $downstream->events()->exists() || $downstream->sets()->exists()) {
                throw ValidationException::withMessages(['result' => 'Koreksi mengubah peserta pertandingan lanjutan yang sudah dimainkan.']);
            }
            $downstream->forceFill([
                'home_team_competition_id' => $homeParticipant,
                'away_team_competition_id' => $awayParticipant,
            ])->save();

            $this->rebuild($downstream);
        }

        $sourceStage = CompetitionStage::whereKey($match->stage_id)->lockForUpdate()->first();
        if ($sourceStage && is_array($sourceStage->qualification_config) && ! empty($sourceStage->qualification_config['first_round_match_ids'])) {
            $match->loadMissing('competition');
            if ($match->competition) {
                $this->syncPrebuiltKnockoutFromStandings($match->competition, $sourceStage, true);
            }
        }
    }

    /**
     * Build placeholder slot labels for Round 1 knockout matches before group/league standings are finalized.
     *
     * @param  array<int, string>  $groupNames
     * @return array<int, array{home: string, away: string}>
     */
    public function buildPlaceholderPairings(
        array $groupNames,
        int $qualifiersPerGroup,
        bool $allowWildcards,
        string $pairingMode,
        int $targetSize,
    ): array {
        $groupCount = count($groupNames);
        $directCount = max(1, $groupCount) * $qualifiersPerGroup;
        $wildcardCount = max(0, $targetSize - $directCount);

        if ($groupCount === 0) {
            $positions = $this->standardSeedPositions($targetSize);
            $pairings = [];
            for ($i = 0; $i < $targetSize / 2; $i++) {
                $pairings[] = [
                    'home' => 'Peringkat '.$positions[$i * 2],
                    'away' => 'Peringkat '.$positions[$i * 2 + 1],
                ];
            }

            return $pairings;
        }

        if ($groupCount === 1) {
            $groupLabel = $groupNames[0];
            $positions = $this->standardSeedPositions($targetSize);
            $pairings = [];
            for ($i = 0; $i < $targetSize / 2; $i++) {
                $homeRank = $positions[$i * 2];
                $awayRank = $positions[$i * 2 + 1];
                $pairings[] = [
                    'home' => ($homeRank === 1 ? 'Juara ' : 'Peringkat '.$homeRank.' ').$groupLabel,
                    'away' => ($awayRank === 1 ? 'Juara ' : 'Peringkat '.$awayRank.' ').$groupLabel,
                ];
            }

            return $pairings;
        }

        $entriesByGroup = [];
        foreach ($groupNames as $groupIndex => $groupName) {
            $groupEntries = [];
            for ($rank = 1; $rank <= $qualifiersPerGroup; $rank++) {
                $groupEntries[] = [
                    'label' => ($rank === 1 ? 'Juara ' : 'Peringkat '.$rank.' ').$groupName,
                    'group_id' => $groupIndex + 1,
                ];
            }
            $entriesByGroup[] = $groupEntries;
        }

        if (
            $pairingMode === 'cross_group'
            && $wildcardCount === 0
            && ($groupCount & ($groupCount - 1)) === 0
        ) {
            $raw = $this->buildSymmetricCrossGroupPairings($entriesByGroup, $groupCount, $qualifiersPerGroup);

            return array_map(fn (array $pair): array => [
                'home' => (string) $pair['home']['label'],
                'away' => (string) $pair['away']['label'],
            ], $raw);
        }

        $flat = [];
        for ($rankIndex = 0; $rankIndex < $qualifiersPerGroup; $rankIndex++) {
            foreach ($entriesByGroup as $groupEntries) {
                $flat[] = $groupEntries[$rankIndex];
            }
        }
        $wildcardRank = $qualifiersPerGroup + 1;
        for ($w = 1; $w <= $wildcardCount; $w++) {
            $flat[] = [
                'label' => 'Peringkat '.$wildcardRank.' Terbaik #'.$w,
                'group_id' => null,
            ];
        }

        $positions = $this->standardSeedPositions($targetSize);
        $pairings = [];
        for ($i = 0; $i < $targetSize / 2; $i++) {
            $pairings[] = [
                'home' => (string) ($flat[$positions[$i * 2] - 1]['label'] ?? 'Peserta lolos'),
                'away' => (string) ($flat[$positions[$i * 2 + 1] - 1]['label'] ?? 'Peserta lolos'),
            ];
        }

        return $pairings;
    }

    private function syncStageLifecycle(MatchGame $match): void
    {
        $stage = CompetitionStage::whereKey($match->stage_id)->lockForUpdate()->first();
        if (! $stage) {
            return;
        }

        $stageMatches = MatchGame::where('competition_id', $match->competition_id)
            ->where('stage_id', $stage->id)
            ->where('status', '!=', 'cancelled')
            ->get(['id', 'is_result_confirmed']);

        $total = $stageMatches->count();
        $confirmed = $stageMatches->where('is_result_confirmed', true)->count();

        if ($total > 0 && $confirmed === $total) {
            if ($stage->status !== 'completed') {
                $stage->forceFill(['status' => 'completed'])->save();
            }

            if (is_array($stage->qualification_config) && ! empty($stage->qualification_config['first_round_match_ids'])) {
                $match->loadMissing('competition');
                if ($match->competition) {
                    $this->syncPrebuiltKnockoutFromStandings($match->competition, $stage, false);
                }
            }

            $stageMatchIds = $stageMatches->pluck('id')->all();
            $nextStageIds = MatchGame::where('competition_id', $match->competition_id)
                ->where('stage_id', '!=', $stage->id)
                ->where(function ($query) use ($stageMatchIds): void {
                    $query->whereIn('source_home_match_id', $stageMatchIds)
                        ->orWhereIn('source_away_match_id', $stageMatchIds);
                })
                ->pluck('stage_id')
                ->unique()
                ->all();

            if ($nextStageIds !== []) {
                CompetitionStage::where('competition_id', $match->competition_id)
                    ->whereIn('id', $nextStageIds)
                    ->where('status', 'pending')
                    ->update(['status' => 'active']);
            }
        } elseif ($stage->status === 'pending') {
            $stage->forceFill(['status' => 'active'])->save();
        }
    }

    private function syncPrebuiltKnockoutFromStandings(
        Competition $competition,
        CompetitionStage $sourceStage,
        bool $isCorrection,
    ): void {
        $config = $sourceStage->qualification_config;
        if (! is_array($config)) {
            return;
        }

        $matchIds = array_values(array_map('intval', $config['first_round_match_ids'] ?? []));
        if ($matchIds === []) {
            return;
        }

        $ruleSet = $competition->ruleSets()->where('status', 'active')->latest('version')->first();
        $context = $this->loadSourceStageContext($competition, $sourceStage, $ruleSet);

        if (! $context['is_complete']) {
            return;
        }

        $plan = $this->evaluatePlanFromContext(
            $competition,
            $context,
            (int) ($config['qualifiers_per_group'] ?? 2),
            (bool) ($config['allow_wildcards'] ?? false),
            (string) ($config['pairing_mode'] ?? 'cross_group'),
        );

        if (! $plan['valid'] || count($plan['resolved_pairings']) !== count($matchIds)) {
            return;
        }

        $firstRoundMatches = MatchGame::where('competition_id', $competition->id)
            ->whereIn('id', $matchIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $targetStageIds = [];

        foreach ($matchIds as $index => $matchId) {
            $koMatch = $firstRoundMatches->get($matchId);
            if (! $koMatch) {
                continue;
            }

            $targetStageIds[] = $koMatch->stage_id;
            $pair = $plan['resolved_pairings'][$index];
            $newHome = (int) $pair['home']['team_competition_id'];
            $newAway = (int) $pair['away']['team_competition_id'];

            if ($koMatch->home_team_competition_id === $newHome && $koMatch->away_team_competition_id === $newAway) {
                continue;
            }

            if ($koMatch->is_result_confirmed
                || in_array($koMatch->status, ['live', 'finished'], true)
                || $koMatch->events()->exists()
                || $koMatch->sets()->exists()) {
                if ($isCorrection) {
                    throw ValidationException::withMessages([
                        'result' => 'Koreksi mengubah peserta babak gugur yang sudah dimainkan.',
                    ]);
                }

                continue;
            }

            $koMatch->forceFill([
                'home_team_competition_id' => $newHome,
                'away_team_competition_id' => $newAway,
            ])->save();
        }

        $uniqueTargetStageIds = array_values(array_unique($targetStageIds));
        if ($uniqueTargetStageIds !== []) {
            CompetitionStage::where('competition_id', $competition->id)
                ->whereIn('id', $uniqueTargetStageIds)
                ->where('status', 'pending')
                ->update(['status' => 'active']);
        }

        $config['populated_at'] = now()->toIso8601String();
        $sourceStage->forceFill(['qualification_config' => $config])->save();
    }

    /**
     * Create a third-place (placement) match for an already-built knockout bracket.
     */
    public function createThirdPlaceMatch(Competition $competition, ?int $createdBy = null): MatchGame
    {
        return DB::transaction(function () use ($competition, $createdBy): MatchGame {
            $placementStage = CompetitionStage::where('competition_id', $competition->id)
                ->where('stage_type', 'placement')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $placementStage) {
                throw ValidationException::withMessages([
                    'placement' => 'Tahap bertipe placement (Perebutan Juara 3) tidak ditemukan pada kompetisi ini.',
                ]);
            }

            $alreadyExists = MatchGame::where('competition_id', $competition->id)
                ->where('stage_id', $placementStage->id)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'placement' => 'Pertandingan Perebutan Juara 3 sudah dibuat.',
                ]);
            }

            $maxRound = (int) MatchGame::where('competition_id', $competition->id)
                ->whereNotNull('bracket_round')
                ->where('status', '!=', 'cancelled')
                ->max('bracket_round');

            if ($maxRound < 2) {
                throw ValidationException::withMessages([
                    'placement' => 'Bracket membutuhkan minimal babak Semi Final (4 tim) untuk membuat laga Perebutan Juara 3.',
                ]);
            }

            $finalMatch = MatchGame::where('competition_id', $competition->id)
                ->where('bracket_round', $maxRound)
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('source_home_match_id')
                ->whereNotNull('source_away_match_id')
                ->orderBy('bracket_position')
                ->first();

            if (! $finalMatch) {
                throw ValidationException::withMessages([
                    'placement' => 'Pertandingan Semi Final sumber untuk Perebutan Juara 3 tidak ditemukan.',
                ]);
            }

            $sf1 = MatchGame::where('competition_id', $competition->id)->whereKey($finalMatch->source_home_match_id)->first();
            $sf2 = MatchGame::where('competition_id', $competition->id)->whereKey($finalMatch->source_away_match_id)->first();

            if (! $sf1 || ! $sf2) {
                throw ValidationException::withMessages([
                    'placement' => 'Pertandingan Semi Final sumber untuk Perebutan Juara 3 tidak ditemukan.',
                ]);
            }

            $loserOf = static function (MatchGame $sf): ?int {
                if (! $sf->is_result_confirmed || $sf->winner_team_competition_id === null) {
                    return null;
                }

                return $sf->winner_team_competition_id === $sf->home_team_competition_id
                    ? $sf->away_team_competition_id
                    : $sf->home_team_competition_id;
            };

            $homeLoser = $loserOf($sf1);
            $awayLoser = $loserOf($sf2);

            $match = MatchGame::create([
                'competition_id' => $competition->id,
                'stage_id' => $placementStage->id,
                'rule_set_id' => $finalMatch->rule_set_id,
                'source_home_match_id' => $sf1->id,
                'source_away_match_id' => $sf2->id,
                'home_team_competition_id' => $homeLoser,
                'away_team_competition_id' => $awayLoser,
                'competition_venue_id' => $finalMatch->competition_venue_id,
                'round_name' => $placementStage->name ?: 'Perebutan Juara 3',
                'match_number' => '3RD',
                'status' => 'scheduled',
                'created_by' => $createdBy,
            ]);

            if ($homeLoser !== null && $awayLoser !== null) {
                $placementStage->forceFill(['status' => 'active'])->save();
            }

            return $match;
        });
    }

    private function resolveActiveRuleSet(Competition $competition): CompetitionRuleSet
    {
        $ruleSet = $competition->ruleSets()->where('status', 'active')->latest('version')->first();
        if (! $ruleSet) {
            throw ValidationException::withMessages(['rule_set' => 'Kompetisi membutuhkan aturan aktif untuk membentuk bracket.']);
        }

        return $ruleSet;
    }

    private function assertStageHasNoBracket(Competition $competition, CompetitionStage $stage): void
    {
        $existing = MatchGame::where('competition_id', $competition->id)
            ->where('stage_id', $stage->id)
            ->whereNotNull('bracket_round')
            ->lockForUpdate()
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages(['bracket' => 'Bracket tahap ini sudah dibuat; gunakan rebuild untuk menghasilkan ulang.']);
        }
    }

    /**
     * @param  array<int, int|null>  $orderedTeamIds
     * @param  array{starts_at: CarbonImmutable, duration_minutes: int, interval_minutes: int, competition_venue_id: ?int, conflict_checker?: callable(array<string, mixed>): void}|null  $scheduleOptions
     * @return array{first_round: array<int, MatchGame>, all: array<int, MatchGame>}
     */
    private function persistBracketTree(
        Competition $competition,
        CompetitionStage $stage,
        int $ruleSetId,
        array $orderedTeamIds,
        ?array $scheduleOptions = null,
        ?int $createdBy = null,
    ): array {
        $count = count($orderedTeamIds);
        $roundCount = (int) log($count, 2);
        $firstRoundMatches = [];
        $allMatches = [];
        $scheduleIndex = 0;

        for ($position = 0; $position < $count / 2; $position++) {
            $homeId = $orderedTeamIds[$position * 2];
            $awayId = $orderedTeamIds[$position * 2 + 1];
            $payload = [
                'competition_id' => $competition->id,
                'stage_id' => $stage->id,
                'rule_set_id' => $ruleSetId,
                'home_team_competition_id' => $homeId,
                'away_team_competition_id' => $awayId,
                'round_name' => $this->roundName($roundCount, 1),
                'match_number' => 'R'.$roundCount.'-M'.($position + 1),
                'bracket_round' => 1,
                'bracket_position' => $position + 1,
                'status' => 'scheduled',
                'created_by' => $createdBy,
            ];
            $payload = $this->applyOptionalSchedule($payload, $scheduleOptions, $scheduleIndex);
            $scheduleIndex++;

            $match = MatchGame::create($payload);
            $firstRoundMatches[] = $match;
            $allMatches[] = $match;
        }

        $placementStage = $roundCount >= 2
            ? CompetitionStage::where('competition_id', $competition->id)
                ->where('stage_type', 'placement')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first()
            : null;
        if ($placementStage !== null) {
            $placementHasMatches = MatchGame::where('competition_id', $competition->id)
                ->where('stage_id', $placementStage->id)
                ->where('status', '!=', 'cancelled')
                ->exists();
            if ($placementHasMatches) {
                $placementStage = null;
            }
        }

        $previousRound = $firstRoundMatches;
        for ($round = 2; $round <= $roundCount; $round++) {
            if ($round === $roundCount && $placementStage !== null && count($previousRound) === 2) {
                $placementPayload = [
                    'competition_id' => $competition->id,
                    'stage_id' => $placementStage->id,
                    'rule_set_id' => $ruleSetId,
                    'source_home_match_id' => $previousRound[0]->id,
                    'source_away_match_id' => $previousRound[1]->id,
                    'round_name' => $placementStage->name ?: 'Perebutan Juara 3',
                    'match_number' => '3RD',
                    'status' => 'scheduled',
                    'created_by' => $createdBy,
                ];
                $placementPayload = $this->applyOptionalSchedule($placementPayload, $scheduleOptions, $scheduleIndex);
                $scheduleIndex++;

                $allMatches[] = MatchGame::create($placementPayload);
            }

            $currentRound = [];
            for ($position = 0; $position < count($previousRound); $position += 2) {
                $payload = [
                    'competition_id' => $competition->id,
                    'stage_id' => $stage->id,
                    'rule_set_id' => $ruleSetId,
                    'source_home_match_id' => $previousRound[$position]->id,
                    'source_away_match_id' => $previousRound[$position + 1]->id,
                    'round_name' => $this->roundName($roundCount, $round),
                    'match_number' => 'R'.($roundCount - $round + 1).'-M'.(int) ($position / 2 + 1),
                    'bracket_round' => $round,
                    'bracket_position' => (int) ($position / 2 + 1),
                    'status' => 'scheduled',
                    'created_by' => $createdBy,
                ];
                $payload = $this->applyOptionalSchedule($payload, $scheduleOptions, $scheduleIndex);
                $scheduleIndex++;

                $match = MatchGame::create($payload);
                $currentRound[] = $match;
                $allMatches[] = $match;
            }
            $previousRound = $currentRound;
        }

        return [
            'first_round' => $firstRoundMatches,
            'all' => $allMatches,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{starts_at: CarbonImmutable, duration_minutes: int, interval_minutes: int, competition_venue_id: ?int, conflict_checker?: callable(array<string, mixed>): void}|null  $scheduleOptions
     * @return array<string, mixed>
     */
    private function applyOptionalSchedule(array $payload, ?array $scheduleOptions, int $scheduleIndex): array
    {
        if ($scheduleOptions === null) {
            return $payload;
        }

        $startsAt = $scheduleOptions['starts_at']->addMinutes($scheduleIndex * $scheduleOptions['interval_minutes']);
        $endsAt = $startsAt->addMinutes($scheduleOptions['duration_minutes']);

        $payload['starts_at'] = $startsAt->format('Y-m-d H:i:s');
        $payload['ends_at'] = $endsAt->format('Y-m-d H:i:s');
        $payload['competition_venue_id'] = $scheduleOptions['competition_venue_id'] ?? null;

        if (isset($scheduleOptions['conflict_checker'])) {
            ($scheduleOptions['conflict_checker'])($payload);
        }

        return $payload;
    }

    /**
     * @return array{
     *   stage: CompetitionStage,
     *   has_groups: bool,
     *   has_multi_groups: bool,
     *   group_count: int,
     *   total_matches: int,
     *   confirmed_matches: int,
     *   pending_matches: int,
     *   unplayed_groups: array<int, string>,
     *   is_complete: bool,
     *   tiebreaker_order: array<int, string>,
     *   tables: array<int, array{group_id: ?int, group_name: ?string, group_index: int, rows: array<int, array<string, mixed>>}>
     * }
     */
    private function loadSourceStageContext(
        Competition $competition,
        CompetitionStage $sourceStage,
        ?CompetitionRuleSet $activeRule,
    ): array {
        $competition->loadMissing(['teamCompetitions.team', 'sport']);

        $eligibleMap = $competition->teamCompetitions
            ->whereIn('status', ['approved', 'active'])
            ->keyBy('id');

        $groups = CompetitionGroup::where('competition_id', $competition->id)
            ->where('stage_id', $sourceStage->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $stageMatches = MatchGame::where('competition_id', $competition->id)
            ->where('stage_id', $sourceStage->id)
            ->where('status', '!=', 'cancelled')
            ->get(['id', 'group_id', 'is_result_confirmed']);

        $totalMatches = $stageMatches->count();
        $confirmedMatches = $stageMatches->where('is_result_confirmed', true)->count();
        $pendingMatches = $totalMatches - $confirmedMatches;

        $tables = [];
        $unplayedGroups = [];

        if ($groups->isNotEmpty()) {
            foreach ($groups->values() as $groupIndex => $group) {
                $groupConfirmed = $stageMatches
                    ->where('group_id', $group->id)
                    ->where('is_result_confirmed', true)
                    ->count();

                if ($groupConfirmed === 0) {
                    $unplayedGroups[] = $group->name;
                }

                $calculated = $this->standingEngine->calculate($competition, $group->id)
                    ->filter(fn (array $row): bool => $eligibleMap->has((int) $row['team_competition_id']))
                    ->values()
                    ->all();

                $tables[] = [
                    'group_id' => $group->id,
                    'group_name' => $group->name,
                    'group_index' => $groupIndex,
                    'rows' => $calculated,
                ];
            }
        } else {
            $calculated = $this->standingEngine->calculate($competition, null, $sourceStage->id)
                ->filter(fn (array $row): bool => $eligibleMap->has((int) $row['team_competition_id']))
                ->values()
                ->all();

            $tables[] = [
                'group_id' => null,
                'group_name' => null,
                'group_index' => 0,
                'rows' => $calculated,
            ];
        }

        return [
            'stage' => $sourceStage,
            'has_groups' => $groups->isNotEmpty(),
            'has_multi_groups' => $groups->count() >= 2,
            'group_count' => $groups->count(),
            'total_matches' => $totalMatches,
            'confirmed_matches' => $confirmedMatches,
            'pending_matches' => $pendingMatches,
            'unplayed_groups' => $unplayedGroups,
            'is_complete' => $totalMatches > 0 && $pendingMatches === 0 && $unplayedGroups === [],
            'tiebreaker_order' => $this->standingEngine->resolveTiebreakerOrder($competition, $activeRule),
            'tables' => $tables,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function evaluatePlanFromContext(
        Competition $competition,
        array $context,
        int $qualifiersPerGroup,
        bool $allowWildcards,
        string $pairingMode,
    ): array {
        $tables = $context['tables'];
        $tableCount = count($tables);
        $hasMultiGroups = (bool) $context['has_multi_groups'];
        $tiebreakerOrder = $context['tiebreaker_order'];
        $isVolleyball = $this->standingEngine->isVolleyball($competition);

        if ($qualifiersPerGroup < 1) {
            return $this->invalidPlan('Jumlah tim lolos minimal 1.', 0, 0, null, false);
        }

        foreach ($tables as $table) {
            $availableCount = count($table['rows']);
            if ($availableCount < $qualifiersPerGroup) {
                $scopeLabel = $table['group_name'] !== null
                    ? $table['group_name']
                    : 'Klasemen '.$context['stage']->name;

                return $this->invalidPlan(
                    $scopeLabel.' hanya memiliki '.$availableCount.' tim peserta aktif, kurang dari kuota '.$qualifiersPerGroup.' tim.',
                    $tableCount * $qualifiersPerGroup,
                    0,
                    null,
                    false,
                );
            }
        }

        $directCount = $tableCount * $qualifiersPerGroup;

        if (! $hasMultiGroups) {
            if (! in_array($directCount, self::SUPPORTED_BRACKET_SIZES, true)) {
                return $this->invalidPlan(
                    'Untuk tahap satu klasemen, pilih '.self::sizeLabel().' tim teratas.',
                    $directCount,
                    0,
                    null,
                    false,
                );
            }
            $targetSize = $directCount;
            $wildcardCount = 0;
        } elseif (in_array($directCount, self::SUPPORTED_BRACKET_SIZES, true)) {
            $targetSize = $directCount;
            $wildcardCount = 0;
        } else {
            $nextPower = $this->nextSupportedBracketSize($directCount);
            if ($nextPower === null) {
                return $this->invalidPlan(
                    'Total tim lolos ('.$directCount.' tim) melebihi batas maksimal '.max(self::SUPPORTED_BRACKET_SIZES).' tim bracket.',
                    $directCount,
                    0,
                    null,
                    false,
                );
            }

            $neededWildcards = $nextPower - $directCount;

            if (! $allowWildcards) {
                $tierRank = $qualifiersPerGroup + 1;

                return $this->invalidPlan(
                    $tableCount.' grup x '.$qualifiersPerGroup.' tim menghasilkan '.$directCount.' tim. Aktifkan penggenap '.$neededWildcards.' peringkat ke-'.$tierRank.' terbaik lintas grup agar genap '.$nextPower.' tim.',
                    $directCount,
                    $neededWildcards,
                    $nextPower,
                    true,
                );
            }

            $targetSize = $nextPower;
            $wildcardCount = $neededWildcards;
        }

        $directEntriesByTable = [];
        $directEntriesFlat = [];

        foreach ($tables as $table) {
            $tableEntries = [];
            for ($rankIndex = 0; $rankIndex < $qualifiersPerGroup; $rankIndex++) {
                $entry = $this->makeQualifiedEntry($table, $rankIndex, false, $isVolleyball);
                $tableEntries[] = $entry;
                $directEntriesFlat[] = $entry;
            }
            $directEntriesByTable[] = $tableEntries;
        }

        $wildcardEntries = [];
        $wildcardRankLabel = null;

        if ($wildcardCount > 0) {
            $remainingPool = [];
            $maxRows = max(array_map(fn (array $t): int => count($t['rows']), $tables));

            for ($rankIndex = $qualifiersPerGroup; $rankIndex < $maxRows; $rankIndex++) {
                $tierCandidates = [];
                foreach ($tables as $table) {
                    if (isset($table['rows'][$rankIndex])) {
                        $tierCandidates[] = $this->makeQualifiedEntry($table, $rankIndex, true, $isVolleyball);
                    }
                }

                usort($tierCandidates, fn (array $a, array $b): int => $this->compareQualifiedEntries($a, $b, $tiebreakerOrder));

                foreach ($tierCandidates as $candidate) {
                    $remainingPool[] = $candidate;
                }
            }

            if (count($remainingPool) < $wildcardCount) {
                return $this->invalidPlan(
                    'Jumlah tim tersisa di grup tidak mencukupi untuk mengambil '.$wildcardCount.' tim peringkat terbaik tambahan.',
                    $directCount,
                    $wildcardCount,
                    $targetSize,
                    true,
                );
            }

            $wildcardEntries = array_slice($remainingPool, 0, $wildcardCount);
            $primaryWildcardTier = $qualifiersPerGroup + 1;
            $wildcardRankLabel = $wildcardCount.' peringkat ke-'.$primaryWildcardTier.' terbaik lintas grup';
        }

        $resolvedPairings = $this->buildFirstRoundPairings(
            $directEntriesByTable,
            $directEntriesFlat,
            $wildcardEntries,
            $targetSize,
            $pairingMode,
            $tiebreakerOrder,
        );

        $roundCount = (int) log($targetSize, 2);
        $firstRoundName = $this->roundName($roundCount, 1);
        $roundsSummary = implode(' → ', array_map(
            fn (int $r): string => $this->roundName($roundCount, $r),
            range(1, $roundCount),
        ));

        $previewPairings = [];
        foreach ($resolvedPairings as $index => $pair) {
            $previewPairings[] = [
                'match_number' => 'R'.$roundCount.'-M'.($index + 1),
                'round_name' => $firstRoundName,
                'home_team_competition_id' => $pair['home']['team_competition_id'],
                'home_name' => $pair['home']['team_name'],
                'home_meta' => $pair['home']['meta'],
                'home_wildcard' => $pair['home']['is_wildcard'],
                'away_team_competition_id' => $pair['away']['team_competition_id'],
                'away_name' => $pair['away']['team_name'],
                'away_meta' => $pair['away']['meta'],
                'away_wildcard' => $pair['away']['is_wildcard'],
            ];
        }

        return [
            'valid' => true,
            'needs_wildcards' => $wildcardCount > 0,
            'direct_count' => $directCount,
            'wildcard_count' => $wildcardCount,
            'target_size' => $targetSize,
            'wildcard_rank_label' => $wildcardRankLabel,
            'rounds_summary' => $roundsSummary,
            'first_round_name' => $firstRoundName,
            'error' => null,
            'pairings' => $previewPairings,
            'resolved_pairings' => $resolvedPairings,
        ];
    }

    /**
     * @param  array{group_id: ?int, group_name: ?string, group_index: int, rows: array<int, array<string, mixed>>}  $table
     * @return array<string, mixed>
     */
    private function makeQualifiedEntry(array $table, int $rankIndex, bool $isWildcard, bool $isVolleyball): array
    {
        $row = $table['rows'][$rankIndex];
        $rank = $rankIndex + 1;
        $points = (int) $row['points'];
        $groupName = $table['group_name'];

        if ($groupName !== null) {
            $rankPrefix = $isWildcard
                ? ' Terbaik #'.$rank.' '.$groupName
                : ($rank === 1 ? 'Juara '.$groupName : 'Peringkat '.$rank.' '.$groupName);
            $rankPrefix = trim($rankPrefix);
        } else {
            $rankPrefix = 'Peringkat '.$rank;
        }

        $tieMetric = $isVolleyball
            ? 'SR '.$row['set_ratio_display']
            : 'SG '.((int) $row['goal_difference'] >= 0 ? '+'.$row['goal_difference'] : (string) $row['goal_difference']);

        return [
            'team_competition_id' => (int) $row['team_competition_id'],
            'team_name' => (string) ($row['team']?->name ?? 'Tim #'.$row['team_competition_id']),
            'group_id' => $table['group_id'],
            'group_name' => $groupName,
            'group_index' => (int) $table['group_index'],
            'group_rank' => $rank,
            'is_wildcard' => $isWildcard,
            'points' => $points,
            'meta' => $rankPrefix.' · '.$points.' poin ('.$tieMetric.')',
            'row' => $row,
        ];
    }

    /**
     * @param  array<int, array<int, array<string, mixed>>>  $directEntriesByTable
     * @param  array<int, array<string, mixed>>  $directEntriesFlat
     * @param  array<int, array<string, mixed>>  $wildcardEntries
     * @param  array<int, string>  $tiebreakerOrder
     * @return array<int, array{home: array<string, mixed>, away: array<string, mixed>}>
     */
    private function buildFirstRoundPairings(
        array $directEntriesByTable,
        array $directEntriesFlat,
        array $wildcardEntries,
        int $targetSize,
        string $pairingMode,
        array $tiebreakerOrder,
    ): array {
        $groupCount = count($directEntriesByTable);
        $qualifiersPerGroup = count($directEntriesByTable[0] ?? []);
        $hasWildcards = $wildcardEntries !== [];

        if (
            $pairingMode === 'cross_group'
            && ! $hasWildcards
            && $groupCount >= 2
            && ($groupCount & ($groupCount - 1)) === 0
        ) {
            return $this->buildSymmetricCrossGroupPairings($directEntriesByTable, $groupCount, $qualifiersPerGroup);
        }

        $allEntries = array_merge($directEntriesFlat, $wildcardEntries);
        usort($allEntries, fn (array $a, array $b): int => $this->compareQualifiedEntries($a, $b, $tiebreakerOrder));

        $positions = $this->standardSeedPositions($targetSize);
        $homes = [];
        $naturalAways = [];

        for ($i = 0; $i < $targetSize / 2; $i++) {
            $homes[] = $allEntries[$positions[$i * 2] - 1];
            $naturalAways[] = $allEntries[$positions[$i * 2 + 1] - 1];
        }

        $aways = ($pairingMode === 'cross_group' && $groupCount >= 2)
            ? $this->assignClashFreeOpponents($homes, $naturalAways)
            : $naturalAways;

        $pairings = [];
        foreach ($homes as $index => $home) {
            $pairings[] = [
                'home' => $home,
                'away' => $aways[$index],
            ];
        }

        return $pairings;
    }

    /**
     * Deterministic symmetric cross-group bracket builder ensuring teams from the same group are placed in opposite halves.
     *
     * @param  array<int, array<int, array<string, mixed>>>  $entriesByGroup
     * @return array<int, array{home: array<string, mixed>, away: array<string, mixed>}>
     */
    private function buildSymmetricCrossGroupPairings(
        array $entriesByGroup,
        int $groupCount,
        int $qualifiersPerGroup,
    ): array {
        if ($qualifiersPerGroup === 1) {
            $winners = array_map(fn (array $groupEntries): array => $groupEntries[0], $entriesByGroup);
            $positions = $this->standardSeedPositions($groupCount);
            $pairings = [];
            for ($i = 0; $i < $groupCount / 2; $i++) {
                $pairings[] = [
                    'home' => $winners[$positions[$i * 2] - 1],
                    'away' => $winners[$positions[$i * 2 + 1] - 1],
                ];
            }

            return $pairings;
        }

        $seedPositions = $this->standardSeedPositions($qualifiersPerGroup);
        $rankPairs = array_chunk($seedPositions, 2);

        $upperHalf = [];
        $lowerHalf = [];

        for ($g = 0; $g < $groupCount; $g += 2) {
            $groupEven = $entriesByGroup[$g];
            $groupOdd = $entriesByGroup[$g + 1];

            foreach ($rankPairs as $chunkIndex => [$highRank, $lowRank]) {
                if ($chunkIndex % 2 === 0) {
                    $upperHalf[] = [
                        'home' => $groupEven[$highRank - 1],
                        'away' => $groupOdd[$lowRank - 1],
                    ];
                    $lowerHalf[] = [
                        'home' => $groupOdd[$highRank - 1],
                        'away' => $groupEven[$lowRank - 1],
                    ];
                } else {
                    $upperHalf[] = [
                        'home' => $groupOdd[$highRank - 1],
                        'away' => $groupEven[$lowRank - 1],
                    ];
                    $lowerHalf[] = [
                        'home' => $groupEven[$highRank - 1],
                        'away' => $groupOdd[$lowRank - 1],
                    ];
                }
            }
        }

        return array_merge($upperHalf, $lowerHalf);
    }

    /**
     * Assign bottom-half seeds to top-half seeds while avoiding same-group clashes in Round 1 with minimal seed displacement.
     *
     * @param  array<int, array<string, mixed>>  $homes
     * @param  array<int, array<string, mixed>>  $naturalAways
     * @return array<int, array<string, mixed>>
     */
    private function assignClashFreeOpponents(array $homes, array $naturalAways): array
    {
        $matchCount = count($homes);
        $used = array_fill(0, $matchCount, false);
        $current = [];

        $solve = function (int $slot) use (&$solve, &$used, &$current, $homes, $naturalAways, $matchCount): ?array {
            if ($slot === $matchCount) {
                return $current;
            }

            $candidateOrder = range(0, $matchCount - 1);
            usort($candidateOrder, fn (int $a, int $b): int => abs($a - $slot) <=> abs($b - $slot) ?: ($a <=> $b));

            foreach ($candidateOrder as $candidateIdx) {
                if ($used[$candidateIdx]) {
                    continue;
                }

                $homeGroup = $homes[$slot]['group_id'];
                $awayGroup = $naturalAways[$candidateIdx]['group_id'];
                if ($homeGroup !== null && $homeGroup === $awayGroup) {
                    continue;
                }

                $used[$candidateIdx] = true;
                $current[$slot] = $naturalAways[$candidateIdx];

                $solution = $solve($slot + 1);
                if ($solution !== null) {
                    return $solution;
                }

                $used[$candidateIdx] = false;
            }

            return null;
        };

        return $solve(0) ?? $naturalAways;
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     * @param  array<int, string>  $tiebreakerOrder
     */
    private function compareQualifiedEntries(array $a, array $b, array $tiebreakerOrder): int
    {
        if ($a['is_wildcard'] !== $b['is_wildcard']) {
            return $a['is_wildcard'] <=> $b['is_wildcard'];
        }

        if ($a['group_rank'] !== $b['group_rank']) {
            return $a['group_rank'] <=> $b['group_rank'];
        }

        $rowComparison = $this->standingEngine->compareRows($a['row'], $b['row'], $tiebreakerOrder);
        if ($rowComparison !== 0) {
            return $rowComparison;
        }

        return $a['group_index'] <=> $b['group_index'];
    }

    /**
     * @return array<string, mixed>
     */
    private function invalidPlan(
        string $error,
        int $directCount,
        int $wildcardCount,
        ?int $targetSize,
        bool $needsWildcards,
    ): array {
        return [
            'valid' => false,
            'needs_wildcards' => $needsWildcards,
            'direct_count' => $directCount,
            'wildcard_count' => $wildcardCount,
            'target_size' => $targetSize,
            'wildcard_rank_label' => null,
            'rounds_summary' => null,
            'first_round_name' => null,
            'error' => $error,
            'pairings' => [],
            'resolved_pairings' => [],
        ];
    }

    private function nextSupportedBracketSize(int $count): ?int
    {
        foreach (self::SUPPORTED_BRACKET_SIZES as $size) {
            if ($size >= $count) {
                return $size;
            }
        }

        return null;
    }

    /**
     * @param  array<int, int>  $quotaChoices
     * @param  array<string, array<string, mixed>>  $plans
     * @return array{0: int, 1: bool}
     */
    private function pickDefaultQuota(array $quotaChoices, array $plans, bool $hasMultiGroups): array
    {
        $preferredOrder = $hasMultiGroups ? [2, 1, 4, 3] : [4, 2, ...array_slice($quotaChoices, 2)];
        $mode = $hasMultiGroups ? 'cross_group' : 'overall_seed';

        foreach ($preferredOrder as $quota) {
            if (! in_array($quota, $quotaChoices, true)) {
                continue;
            }
            if (($plans[$quota.'_0_'.$mode]['valid'] ?? false) === true) {
                return [$quota, false];
            }
        }

        foreach ($preferredOrder as $quota) {
            if (! in_array($quota, $quotaChoices, true)) {
                continue;
            }
            if (($plans[$quota.'_1_'.$mode]['valid'] ?? false) === true) {
                return [$quota, true];
            }
        }

        return [$quotaChoices[0], false];
    }

    /**
     * @param  array<int, int>  $teamIds
     * @return array<int, int|null>
     */
    private function seedOrder(array $teamIds): array
    {
        $count = count($teamIds);
        $sortBySeed = TeamCompetition::whereIn('id', $teamIds)
            ->orderByRaw('seed_number IS NULL')
            ->orderBy('seed_number')
            ->pluck('id')
            ->all();

        $seeds = $sortBySeed ?: $teamIds;
        $result = $this->standardSeedPositions($count);

        return array_map(fn (int $position) => $seeds[$position - 1] ?? null, $result);
    }

    /**
     * @return array<int, int>
     */
    public function standardSeedPositions(int $count): array
    {
        $positions = [1, 2];
        for ($size = 4; $size <= $count; $size *= 2) {
            $expanded = [];
            foreach ($positions as $seed) {
                $expanded[] = $seed;
                $expanded[] = $size + 1 - $seed;
            }
            $positions = $expanded;
        }

        return $positions;
    }

    public function roundName(int $roundCount, int $round): string
    {
        $remaining = $roundCount - $round + 1;

        return match ($remaining) {
            1 => 'Final',
            2 => 'Semi Final',
            3 => 'Quarter Final',
            default => (2 ** $remaining).' Besar',
        };
    }
}
