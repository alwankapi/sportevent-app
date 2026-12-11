<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\CompetitionStage;
use App\Models\GroupTeam;
use App\Models\MatchGame;
use App\Models\TeamCompetition;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TournamentFlowEngine
{
    /**
     * @var array<int, int>
     */
    private const SUPPORTED_BRACKET_SIZES = [2, 4, 8, 16];

    public function __construct(
        private readonly RoundRobinScheduler $roundRobinScheduler,
        private readonly BracketEngine $bracketEngine,
    ) {}

    /**
     * Inspect competition structure and compute defaults/preview for one-click automatic flow generation.
     *
     * @return array<string, mixed>
     */
    public function inspect(Competition $competition): array
    {
        $competition->loadMissing([
            'sport',
            'activeRuleSet',
            'ruleSets',
            'stages.groups',
            'competitionVenues.venue',
            'teamCompetitions.team',
        ]);

        $stages = $competition->stages->sortBy(fn (CompetitionStage $s): array => [$s->sort_order, $s->id])->values();
        $hasExistingMatches = MatchGame::where('competition_id', $competition->id)
            ->where('status', '!=', 'cancelled')
            ->exists();

        $activeRuleSet = $competition->activeRuleSet
            ?? $competition->ruleSets->where('status', 'active')->sortByDesc('version')->first();

        $eligibleTeams = $competition->teamCompetitions
            ->whereIn('status', ['approved', 'active'])
            ->sortBy(fn (TeamCompetition $tc): array => [$tc->seed_number === null, $tc->seed_number, $tc->id])
            ->values();

        $preliminaryStage = $stages->first(fn (CompetitionStage $s): bool => in_array($s->stage_type, ['group', 'league'], true));
        $eliminationStages = $stages->filter(fn (CompetitionStage $s): bool => in_array($s->stage_type, ['knockout', 'final'], true))->values();
        $placementStage = $stages->first(fn (CompetitionStage $s): bool => $s->stage_type === 'placement');

        $groupCounts = GroupTeam::where('competition_id', $competition->id)
            ->selectRaw('competition_group_id, COUNT(*) as total')
            ->groupBy('competition_group_id')
            ->pluck('total', 'competition_group_id')
            ->map(fn ($c): int => (int) $c)
            ->all();

        $primaryVenue = $competition->competitionVenues->firstWhere('is_primary', true)
            ?? $competition->competitionVenues->first();

        $defaultDuration = $this->resolveDefaultDuration($competition, $activeRuleSet);
        $blockingReason = null;
        $groupSummaries = [];
        $preliminaryMatchCount = 0;
        $flowType = 'empty';
        $hasMultiGroups = false;
        $quotaChoices = [];
        $defaultQuota = 2;
        $defaultWildcards = false;
        $defaultPairingMode = 'cross_group';
        $knockoutPlans = [];

        if ($activeRuleSet === null) {
            $blockingReason = 'Aktifkan minimal satu versi aturan pada halaman Aturan & Poin terlebih dahulu.';
        } elseif ($stages->isEmpty()) {
            $blockingReason = 'Tambahkan minimal satu tahap pada halaman Struktur & Venue terlebih dahulu.';
        } elseif ($preliminaryStage !== null) {
            $groups = $preliminaryStage->groups->sortBy(fn ($g): array => [$g->sort_order, $g->id])->values();

            if ($groups->isNotEmpty()) {
                $hasMultiGroups = $groups->count() >= 2;
                $flowType = $eliminationStages->isNotEmpty() ? 'group_to_knockout' : 'group_only';
                $minGroupTeams = PHP_INT_MAX;
                $totalGroupTeams = 0;

                foreach ($groups as $group) {
                    $count = (int) ($groupCounts[$group->id] ?? 0);
                    $minGroupTeams = min($minGroupTeams, $count);
                    $totalGroupTeams += $count;
                    $singleMatches = $count >= 2 ? intdiv($count * ($count - 1), 2) : 0;
                    $preliminaryMatchCount += $singleMatches;

                    $groupSummaries[] = [
                        'id' => $group->id,
                        'name' => $group->name,
                        'team_count' => $count,
                        'single_rr_matches' => $singleMatches,
                    ];
                }

                $underfilled = collect($groupSummaries)->first(fn (array $g): bool => $g['team_count'] < 2);
                if ($underfilled !== null) {
                    $blockingReason = $underfilled['name'].' membutuhkan minimal 2 tim sebelum jadwal otomatis bisa dibuat.';
                } else {
                    $quotaChoices = $hasMultiGroups ? [1, 2, 3, 4] : [2, 4, 8, 16];
                    $knockoutPlans = $this->buildKnockoutPlans($groups->count(), $minGroupTeams, $totalGroupTeams, $hasMultiGroups, $quotaChoices);
                    [$defaultQuota, $defaultWildcards] = $this->pickBestKnockoutPlan($quotaChoices, $knockoutPlans, $hasMultiGroups);
                    $defaultPairingMode = $hasMultiGroups ? 'cross_group' : 'overall_seed';
                }
            } else {
                $flowType = $eliminationStages->isNotEmpty() ? 'league_to_knockout' : 'league_only';
                $teamCount = $eligibleTeams->count();

                if ($teamCount < 2) {
                    $blockingReason = 'Minimal 2 tim aktif/disetujui dibutuhkan untuk membuat jadwal otomatis.';
                } else {
                    $preliminaryMatchCount = intdiv($teamCount * ($teamCount - 1), 2);
                    $quotaChoices = [2, 4, 8, 16];
                    $knockoutPlans = $this->buildKnockoutPlans(1, $teamCount, $teamCount, false, $quotaChoices);
                    [$defaultQuota, $defaultWildcards] = $this->pickBestKnockoutPlan($quotaChoices, $knockoutPlans, false);
                    $defaultPairingMode = 'overall_seed';
                }
            }
        } elseif ($eliminationStages->isNotEmpty()) {
            $flowType = 'knockout_only';
            $teamCount = $eligibleTeams->count();

            if (! in_array($teamCount, self::SUPPORTED_BRACKET_SIZES, true)) {
                $blockingReason = 'Kompetisi sistem gugur langsung membutuhkan 2, 4, 8, atau 16 tim aktif/disetujui (saat ini '.$teamCount.' tim).';
            }
        } else {
            $blockingReason = 'Tambahkan tahap bertipe grup, liga, atau knockout di halaman Struktur & Venue.';
        }

        return [
            'has_existing_matches' => $hasExistingMatches,
            'can_generate' => ! $hasExistingMatches && $blockingReason === null,
            'blocking_reason' => $blockingReason,
            'flow_type' => $flowType,
            'preliminary_stage' => $preliminaryStage,
            'elimination_stages' => $eliminationStages,
            'placement_stage' => $placementStage,
            'has_elimination_stage' => $eliminationStages->isNotEmpty(),
            'group_summaries' => $groupSummaries,
            'has_multi_groups' => $hasMultiGroups,
            'preliminary_single_matches' => $preliminaryMatchCount,
            'eligible_team_count' => $eligibleTeams->count(),
            'active_rule_set_id' => $activeRuleSet?->id,
            'default_venue_id' => $primaryVenue?->id,
            'default_duration_minutes' => $defaultDuration,
            'default_interval_minutes' => max($defaultDuration + 30, 120),
            'quota_choices' => $quotaChoices,
            'default_quota' => $defaultQuota,
            'default_wildcards' => $defaultWildcards,
            'default_pairing_mode' => $defaultPairingMode,
            'knockout_plans' => $knockoutPlans,
        ];
    }

    /**
     * Generate full tournament schedule & bracket in a single atomic transaction.
     *
     * @param  array{
     *   starts_at: CarbonImmutable,
     *   duration_minutes: int,
     *   interval_minutes: int,
     *   rule_set_id: int,
     *   competition_venue_id: ?int,
     *   double_round_robin: bool,
     *   include_knockout: bool,
     *   qualifiers_per_group: ?int,
     *   allow_wildcards: bool,
     *   pairing_mode: string
     * }  $options
     * @param  callable(array<string, mixed>): void  $conflictChecker
     * @return array{preliminary_matches: int, knockout_matches: int, total_matches: int, bracket_size: int}
     */
    public function generate(
        Competition $competition,
        array $options,
        int $actorId,
        callable $conflictChecker,
    ): array {
        return DB::transaction(function () use ($competition, $options, $actorId, $conflictChecker): array {
            $lockedCompetition = Competition::whereKey($competition->id)->lockForUpdate()->firstOrFail();

            $existingActive = MatchGame::where('competition_id', $lockedCompetition->id)
                ->where('status', '!=', 'cancelled')
                ->lockForUpdate()
                ->exists();

            if ($existingActive) {
                throw ValidationException::withMessages([
                    'flow' => 'Jadwal kompetisi sudah pernah dibuat. Alur otomatis hanya perlu dijalankan satu kali.',
                ]);
            }

            $plan = $this->inspect($lockedCompetition);

            if ($plan['blocking_reason'] !== null) {
                throw ValidationException::withMessages(['flow' => $plan['blocking_reason']]);
            }

            /** @var CompetitionStage|null $preliminaryStage */
            $preliminaryStage = $plan['preliminary_stage'];
            /** @var Collection<int, CompetitionStage> $eliminationStages */
            $eliminationStages = $plan['elimination_stages'];
            /** @var CompetitionStage|null $placementStage */
            $placementStage = $plan['placement_stage'];

            $cursor = $options['starts_at'];
            $duration = $options['duration_minutes'];
            $interval = $options['interval_minutes'];
            $ruleSetId = $options['rule_set_id'];
            $venueId = $options['competition_venue_id'];
            $preliminaryCreated = 0;
            $knockoutCreated = 0;
            $bracketSize = 0;

            if ($preliminaryStage !== null) {
                $groups = $preliminaryStage->groups->sortBy(fn ($g): array => [$g->sort_order, $g->id])->values();
                $double = (bool) $options['double_round_robin'];

                if ($groups->isNotEmpty()) {
                    $queues = [];
                    $groupNumbers = [];

                    foreach ($groups as $gIndex => $group) {
                        $teamIds = GroupTeam::where('competition_id', $lockedCompetition->id)
                            ->where('competition_group_id', $group->id)
                            ->orderByRaw('seed_number IS NULL')
                            ->orderBy('seed_number')
                            ->pluck('team_competition_id')
                            ->all();

                        $queues[] = [
                            'group' => $group,
                            'prefix' => $this->groupPrefix($group->name, $gIndex),
                            'pairings' => $this->roundRobinScheduler->generatePairings($teamIds, $double),
                        ];
                        $groupNumbers[$group->id] = 0;
                    }

                    $maxPairings = max(array_map(fn (array $q): int => count($q['pairings']), $queues));

                    for ($idx = 0; $idx < $maxPairings; $idx++) {
                        foreach ($queues as $queue) {
                            if (! isset($queue['pairings'][$idx])) {
                                continue;
                            }

                            $pairing = $queue['pairings'][$idx];
                            $group = $queue['group'];
                            $groupNumbers[$group->id]++;

                            $startsAt = $cursor;
                            $endsAt = $startsAt->addMinutes($duration);
                            $cursor = $cursor->addMinutes($interval);

                            $payload = [
                                'competition_id' => $lockedCompetition->id,
                                'stage_id' => $preliminaryStage->id,
                                'group_id' => $group->id,
                                'rule_set_id' => $ruleSetId,
                                'home_team_competition_id' => $pairing['home_team_competition_id'],
                                'away_team_competition_id' => $pairing['away_team_competition_id'],
                                'competition_venue_id' => $venueId,
                                'round_name' => $pairing['round_name'],
                                'match_number' => $queue['prefix'].'-'.str_pad((string) $groupNumbers[$group->id], 2, '0', STR_PAD_LEFT),
                                'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                                'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                                'status' => 'scheduled',
                                'created_by' => $actorId,
                            ];

                            $conflictChecker($payload);
                            MatchGame::create($payload);
                            $preliminaryCreated++;
                        }
                    }
                } else {
                    $teamIds = TeamCompetition::where('competition_id', $lockedCompetition->id)
                        ->whereIn('status', ['approved', 'active'])
                        ->orderByRaw('seed_number IS NULL')
                        ->orderBy('seed_number')
                        ->pluck('id')
                        ->all();

                    $pairings = $this->roundRobinScheduler->generatePairings($teamIds, $double);

                    foreach ($pairings as $index => $pairing) {
                        $startsAt = $cursor;
                        $endsAt = $startsAt->addMinutes($duration);
                        $cursor = $cursor->addMinutes($interval);

                        $payload = [
                            'competition_id' => $lockedCompetition->id,
                            'stage_id' => $preliminaryStage->id,
                            'group_id' => null,
                            'rule_set_id' => $ruleSetId,
                            'home_team_competition_id' => $pairing['home_team_competition_id'],
                            'away_team_competition_id' => $pairing['away_team_competition_id'],
                            'competition_venue_id' => $venueId,
                            'round_name' => $pairing['round_name'],
                            'match_number' => 'L-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                            'status' => 'scheduled',
                            'created_by' => $actorId,
                        ];

                        $conflictChecker($payload);
                        MatchGame::create($payload);
                        $preliminaryCreated++;
                    }
                }

                $preliminaryStage->forceFill(['status' => 'active'])->save();

                $shouldBuildKnockout = (bool) $options['include_knockout'];

                if ($shouldBuildKnockout) {
                    $quota = (int) ($options['qualifiers_per_group'] ?: $plan['default_quota']);
                    $allowWildcards = (bool) $options['allow_wildcards'];
                    $pairingMode = $plan['has_multi_groups'] ? (string) $options['pairing_mode'] : 'overall_seed';
                    $planKey = $quota.'_'.($allowWildcards ? '1' : '0');
                    $selectedKoPlan = $plan['knockout_plans'][$planKey] ?? null;

                    if (! is_array($selectedKoPlan) || ! ($selectedKoPlan['valid'] ?? false)) {
                        throw ValidationException::withMessages([
                            'qualifiers_per_group' => $selectedKoPlan['error'] ?? 'Konfigurasi tim lolos ke babak gugur tidak valid untuk jumlah grup/tim saat ini.',
                        ]);
                    }

                    $bracketSize = (int) $selectedKoPlan['target_size'];

                    if ($eliminationStages->isEmpty()) {
                        $maxSort = (int) CompetitionStage::where('competition_id', $lockedCompetition->id)->max('sort_order');
                        $createdKoStage = CompetitionStage::create([
                            'competition_id' => $lockedCompetition->id,
                            'name' => 'Babak Gugur',
                            'stage_type' => 'knockout',
                            'sort_order' => $maxSort + 1,
                            'status' => 'pending',
                        ]);
                        $eliminationStages = collect([$createdKoStage]);
                    }

                    $groupNames = $groups->pluck('name')->values()->all();
                    $placeholderPairs = $this->bracketEngine->buildPlaceholderPairings(
                        $groupNames,
                        $quota,
                        $allowWildcards,
                        $pairingMode,
                        $bracketSize,
                    );

                    $tree = $this->persistMultiStageBracket(
                        $lockedCompetition,
                        $eliminationStages,
                        $placementStage,
                        $ruleSetId,
                        $bracketSize,
                        null,
                        $cursor,
                        $duration,
                        $interval,
                        $venueId,
                        $actorId,
                        $conflictChecker,
                    );

                    $knockoutCreated = count($tree['all']);
                    $slotLabels = [];
                    foreach ($tree['first_round'] as $idx => $koMatch) {
                        $slotLabels[(string) $koMatch->id] = $placeholderPairs[$idx] ?? [
                            'home' => 'Peserta lolos',
                            'away' => 'Peserta lolos',
                        ];
                    }

                    $preliminaryStage->forceFill([
                        'qualification_config' => [
                            'target_stage_id' => $tree['first_round'][0]->stage_id,
                            'first_round_match_ids' => array_map(fn (MatchGame $m): int => $m->id, $tree['first_round']),
                            'qualifiers_per_group' => $quota,
                            'allow_wildcards' => $allowWildcards,
                            'pairing_mode' => $pairingMode,
                            'target_size' => $bracketSize,
                            'slot_labels' => $slotLabels,
                            'populated_at' => null,
                        ],
                    ])->save();

                    $pendingStageIds = $eliminationStages->pluck('id')->all();
                    if ($placementStage !== null) {
                        $pendingStageIds[] = $placementStage->id;
                    }
                    CompetitionStage::where('competition_id', $lockedCompetition->id)
                        ->whereIn('id', $pendingStageIds)
                        ->update(['status' => 'pending']);
                }
            } else {
                // Pure knockout competition
                $eligibleTeamIds = TeamCompetition::where('competition_id', $lockedCompetition->id)
                    ->whereIn('status', ['approved', 'active'])
                    ->orderByRaw('seed_number IS NULL')
                    ->orderBy('seed_number')
                    ->pluck('id')
                    ->all();

                $bracketSize = count($eligibleTeamIds);
                $orderedTeams = $this->orderByStandardSeeds($eligibleTeamIds);

                $tree = $this->persistMultiStageBracket(
                    $lockedCompetition,
                    $eliminationStages,
                    $placementStage,
                    $ruleSetId,
                    $bracketSize,
                    $orderedTeams,
                    $cursor,
                    $duration,
                    $interval,
                    $venueId,
                    $actorId,
                    $conflictChecker,
                );

                $knockoutCreated = count($tree['all']);
                $activeStageId = $tree['first_round'][0]->stage_id;

                $pendingStageIds = $eliminationStages->pluck('id')->all();
                if ($placementStage !== null) {
                    $pendingStageIds[] = $placementStage->id;
                }
                CompetitionStage::where('competition_id', $lockedCompetition->id)
                    ->whereIn('id', $pendingStageIds)
                    ->update(['status' => 'pending']);

                CompetitionStage::whereKey($activeStageId)->update(['status' => 'active']);
            }

            return [
                'preliminary_matches' => $preliminaryCreated,
                'knockout_matches' => $knockoutCreated,
                'total_matches' => $preliminaryCreated + $knockoutCreated,
                'bracket_size' => $bracketSize,
            ];
        });
    }

    /**
     * @param  Collection<int, CompetitionStage>  $eliminationStages
     * @param  array<int, int>|null  $orderedTeamIds
     * @param  callable(array<string, mixed>): void  $conflictChecker
     * @return array{first_round: array<int, MatchGame>, all: array<int, MatchGame>}
     */
    private function persistMultiStageBracket(
        Competition $competition,
        Collection $eliminationStages,
        ?CompetitionStage $placementStage,
        int $ruleSetId,
        int $bracketSize,
        ?array $orderedTeamIds,
        CarbonImmutable $startAt,
        int $duration,
        int $interval,
        ?int $venueId,
        int $actorId,
        callable $conflictChecker,
    ): array {
        $roundCount = (int) log($bracketSize, 2);
        $roundStageMap = $this->mapRoundsToStages($eliminationStages, $roundCount);

        $cursor = $startAt;
        $firstRoundMatches = [];
        $allMatches = [];

        for ($position = 0; $position < $bracketSize / 2; $position++) {
            $startsAt = $cursor;
            $endsAt = $startsAt->addMinutes($duration);
            $cursor = $cursor->addMinutes($interval);

            $payload = [
                'competition_id' => $competition->id,
                'stage_id' => $roundStageMap[1]->id,
                'rule_set_id' => $ruleSetId,
                'home_team_competition_id' => $orderedTeamIds !== null ? ($orderedTeamIds[$position * 2] ?? null) : null,
                'away_team_competition_id' => $orderedTeamIds !== null ? ($orderedTeamIds[$position * 2 + 1] ?? null) : null,
                'competition_venue_id' => $venueId,
                'round_name' => $this->roundName($roundCount, 1),
                'match_number' => $this->matchCode($roundCount, 1, $position + 1),
                'bracket_round' => 1,
                'bracket_position' => $position + 1,
                'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                'status' => 'scheduled',
                'created_by' => $actorId,
            ];

            $conflictChecker($payload);
            $match = MatchGame::create($payload);
            $firstRoundMatches[] = $match;
            $allMatches[] = $match;
        }

        $previousRound = $firstRoundMatches;
        for ($round = 2; $round <= $roundCount; $round++) {
            if ($round === $roundCount && $placementStage !== null && count($previousRound) === 2) {
                $startsAt = $cursor;
                $endsAt = $startsAt->addMinutes($duration);
                $cursor = $cursor->addMinutes($interval);

                $placementPayload = [
                    'competition_id' => $competition->id,
                    'stage_id' => $placementStage->id,
                    'rule_set_id' => $ruleSetId,
                    'source_home_match_id' => $previousRound[0]->id,
                    'source_away_match_id' => $previousRound[1]->id,
                    'competition_venue_id' => $venueId,
                    'round_name' => $placementStage->name ?: 'Perebutan Juara 3',
                    'match_number' => '3RD',
                    'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                    'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                    'status' => 'scheduled',
                    'created_by' => $actorId,
                ];

                $conflictChecker($placementPayload);
                $allMatches[] = MatchGame::create($placementPayload);
            }

            $currentRound = [];
            for ($position = 0; $position < count($previousRound); $position += 2) {
                $startsAt = $cursor;
                $endsAt = $startsAt->addMinutes($duration);
                $cursor = $cursor->addMinutes($interval);

                $payload = [
                    'competition_id' => $competition->id,
                    'stage_id' => $roundStageMap[$round]->id,
                    'rule_set_id' => $ruleSetId,
                    'source_home_match_id' => $previousRound[$position]->id,
                    'source_away_match_id' => $previousRound[$position + 1]->id,
                    'competition_venue_id' => $venueId,
                    'round_name' => $this->roundName($roundCount, $round),
                    'match_number' => $this->matchCode($roundCount, $round, (int) ($position / 2 + 1)),
                    'bracket_round' => $round,
                    'bracket_position' => (int) ($position / 2 + 1),
                    'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                    'ends_at' => $endsAt->format('Y-m-d H:i:s'),
                    'status' => 'scheduled',
                    'created_by' => $actorId,
                ];

                $conflictChecker($payload);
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
     * Align knockout rounds from the Final backwards across available knockout/final stages.
     *
     * @param  Collection<int, CompetitionStage>  $stages
     * @return array<int, CompetitionStage>
     */
    private function mapRoundsToStages(Collection $stages, int $roundCount): array
    {
        $ordered = $stages->values();
        $stageCount = $ordered->count();
        $map = [];

        for ($round = $roundCount; $round >= 1; $round--) {
            $offsetFromEnd = $roundCount - $round;
            $stageIndex = max(0, $stageCount - 1 - $offsetFromEnd);
            $map[$round] = $ordered[$stageIndex];
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $quotaChoices
     * @return array<string, array<string, mixed>>
     */
    private function buildKnockoutPlans(
        int $tableCount,
        int $minTableTeams,
        int $totalTableTeams,
        bool $hasMultiGroups,
        array $quotaChoices,
    ): array {
        $plans = [];

        foreach ($quotaChoices as $quota) {
            foreach ([false, true] as $allowWildcards) {
                $key = $quota.'_'.($allowWildcards ? '1' : '0');

                if ($minTableTeams < $quota) {
                    $plans[$key] = [
                        'valid' => false,
                        'needs_wildcards' => false,
                        'target_size' => null,
                        'wildcard_count' => 0,
                        'knockout_matches' => 0,
                        'rounds_summary' => null,
                        'error' => 'Jumlah tim di salah satu grup kurang dari '.$quota.' tim.',
                    ];

                    continue;
                }

                $direct = $tableCount * $quota;

                if (! $hasMultiGroups) {
                    if (! in_array($direct, self::SUPPORTED_BRACKET_SIZES, true)) {
                        $plans[$key] = [
                            'valid' => false,
                            'needs_wildcards' => false,
                            'target_size' => null,
                            'wildcard_count' => 0,
                            'knockout_matches' => 0,
                            'rounds_summary' => null,
                            'error' => 'Pilih 2, 4, 8, atau 16 tim teratas untuk babak gugur.',
                        ];

                        continue;
                    }

                    $targetSize = $direct;
                    $wildcards = 0;
                } elseif (in_array($direct, self::SUPPORTED_BRACKET_SIZES, true)) {
                    $targetSize = $direct;
                    $wildcards = 0;
                } else {
                    $nextPower = collect(self::SUPPORTED_BRACKET_SIZES)->first(fn (int $s): bool => $s >= $direct);
                    if ($nextPower === null) {
                        $plans[$key] = [
                            'valid' => false,
                            'needs_wildcards' => false,
                            'target_size' => null,
                            'wildcard_count' => 0,
                            'knockout_matches' => 0,
                            'rounds_summary' => null,
                            'error' => 'Total tim lolos melebihi batas 16 tim bracket.',
                        ];

                        continue;
                    }

                    $needed = $nextPower - $direct;
                    if (! $allowWildcards) {
                        $plans[$key] = [
                            'valid' => false,
                            'needs_wildcards' => true,
                            'target_size' => $nextPower,
                            'wildcard_count' => $needed,
                            'knockout_matches' => 0,
                            'rounds_summary' => null,
                            'error' => $tableCount.' grup × '.$quota.' = '.$direct.' tim. Aktifkan '.$needed.' peringkat terbaik lintas grup untuk genap '.$nextPower.' tim.',
                        ];

                        continue;
                    }

                    if ($totalTableTeams < $nextPower) {
                        $plans[$key] = [
                            'valid' => false,
                            'needs_wildcards' => true,
                            'target_size' => $nextPower,
                            'wildcard_count' => $needed,
                            'knockout_matches' => 0,
                            'rounds_summary' => null,
                            'error' => 'Total tim peserta ('.$totalTableTeams.') belum cukup untuk '.$nextPower.' slot bracket.',
                        ];

                        continue;
                    }

                    $targetSize = $nextPower;
                    $wildcards = $needed;
                }

                $roundCount = (int) log($targetSize, 2);
                $roundsSummary = implode(' → ', array_map(
                    fn (int $r): string => $this->roundName($roundCount, $r),
                    range(1, $roundCount),
                ));

                $plans[$key] = [
                    'valid' => true,
                    'needs_wildcards' => $wildcards > 0,
                    'target_size' => $targetSize,
                    'wildcard_count' => $wildcards,
                    'knockout_matches' => $targetSize - 1,
                    'rounds_summary' => $roundsSummary,
                    'error' => null,
                ];
            }
        }

        return $plans;
    }

    /**
     * @param  array<int, int>  $quotaChoices
     * @param  array<string, array<string, mixed>>  $plans
     * @return array{0: int, 1: bool}
     */
    private function pickBestKnockoutPlan(array $quotaChoices, array $plans, bool $hasMultiGroups): array
    {
        $order = $hasMultiGroups ? [2, 1, 4, 3] : [4, 2, 8, 16];

        foreach ($order as $q) {
            if (($plans[$q.'_0']['valid'] ?? false) === true) {
                return [$q, false];
            }
        }

        foreach ($order as $q) {
            if (($plans[$q.'_1']['valid'] ?? false) === true) {
                return [$q, true];
            }
        }

        return [$quotaChoices[0] ?? 2, false];
    }

    private function resolveDefaultDuration(Competition $competition, ?CompetitionRuleSet $ruleSet): int
    {
        $isVolleyball = $competition->sport?->code === 'volleyball'
            || $competition->sport?->scoring_model === 'set_based';

        if ($isVolleyball) {
            return 60;
        }

        $cfg = $ruleSet?->sport_config ?? [];
        $periods = (int) ($cfg['periods'] ?? 2);
        $periodMinutes = (int) ($cfg['period_minutes'] ?? ($competition->sport?->code === 'futsal' ? 20 : 45));

        return max(10, min(240, $periods * $periodMinutes));
    }

    private function groupPrefix(string $groupName, int $index): string
    {
        if (preg_match('/([A-Za-z0-9]+)\s*$/', trim($groupName), $matches) === 1) {
            $token = strtoupper($matches[1]);
            if (strlen($token) <= 3) {
                return 'G'.$token;
            }
        }

        return 'G'.($index + 1);
    }

    private function matchCode(int $roundCount, int $round, int $position): string
    {
        $remaining = $roundCount - $round + 1;

        return match ($remaining) {
            1 => 'FINAL',
            2 => 'SF-'.$position,
            3 => 'QF-'.$position,
            default => 'R'.$remaining.'-M'.$position,
        };
    }

    private function roundName(int $roundCount, int $round): string
    {
        $remaining = $roundCount - $round + 1;

        return match ($remaining) {
            1 => 'Final',
            2 => 'Semi Final',
            3 => 'Quarter Final',
            default => 'Babak '.$remaining,
        };
    }

    /**
     * @param  array<int, int>  $teamIds
     * @return array<int, int>
     */
    private function orderByStandardSeeds(array $teamIds): array
    {
        $count = count($teamIds);
        $positions = match ($count) {
            2 => [1, 2],
            4 => [1, 4, 2, 3],
            8 => [1, 8, 4, 5, 2, 7, 3, 6],
            16 => [1, 16, 8, 9, 4, 13, 5, 12, 2, 15, 7, 10, 3, 14, 6, 11],
            default => range(1, $count),
        };

        return array_map(fn (int $pos): int => $teamIds[$pos - 1], $positions);
    }
}
