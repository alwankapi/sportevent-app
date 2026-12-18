<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRuleSet;
use App\Models\Event;
use App\Models\Sport;
use App\Models\User;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use App\Support\SlugGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(CompetitionAccess::allowsAny($user, 'view'), 403);

        $activeEventId = AdminEventContext::activeEventId($user);

        $competitions = CompetitionAccess::competitionsQuery($user, 'view')
            ->with(['event', 'sport'])
            ->when($activeEventId !== null, fn ($query) => $query->where('event_id', $activeEventId))
            ->where('status', $request->boolean('archived') ? '=' : '!=', 'archived')
            ->orderByDesc('id')
            ->paginate(25)->withQueryString();

        $eventIds = $competitions->pluck('event_id')->unique();
        $archiveEventIds = $user->hasPermission('competitions.archive')
            ? $eventIds
            : CompetitionAccess::assignments($user, 'archive')->whereIn('event_id', $eventIds)->pluck('event_id');

        return view('admin.competitions.index', [
            'title' => 'Kompetisi',
            'archiveEventIds' => $archiveEventIds,
            'canDelete' => $request->boolean('archived') && $user->hasRole('super_admin'),
            'competitions' => $competitions,
        ]);
    }

    public function create(Request $request): View
    {
        $events = CompetitionAccess::eventsQuery($request->user(), 'create')
            ->orderByDesc('id')
            ->get();

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.competitions.create', [
            'title' => 'Tambah Kompetisi',
            'canCreateStandalone' => $this->canCreateStandalone($request->user()),
            'activeEventId' => AdminEventContext::activeEventId($request->user()),
            'events' => $events,
            'sports' => $sports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(CompetitionAccess::allowsAny($user, 'create'), 403);

        $standalone = $request->input('event_id') === 'standalone';
        if ($standalone) {
            abort_unless($this->canCreateStandalone($user), 403);
        } elseif (is_numeric($request->input('event_id'))) {
            abort_unless(CompetitionAccess::allowsEvent($user, (int) $request->input('event_id'), 'create'), 403);
        }

        $data = $request->validate([
            ...($standalone ? [
                'starts_on' => ['required', 'date_format:Y-m-d'],
                'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            ] : [
                'event_id' => ['required', 'integer', Rule::exists('events', 'id')->whereNot('status', 'archived')],
            ]),
            'sport_id' => ['required', 'integer', Rule::exists('sports', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:191', 'unique:competitions,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'format' => ['required', 'in:group_stage,knockout,league'],
            'status' => ['required', 'in:draft,registration_open,ongoing,completed'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after:registration_opens_at'],
        ], [
            'starts_on.required' => 'Isi tanggal mulai kompetisi.',
            'starts_on.date_format' => 'Tanggal mulai tidak valid.',
            'ends_on.date_format' => 'Tanggal selesai tidak valid.',
            'ends_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        if (! $standalone) {
            abort_unless(CompetitionAccess::allowsEvent($user, (int) $data['event_id'], 'create'), 403);
        }

        $data['slug'] = SlugGenerator::unique('competitions', $data['name'], $data['slug'] ?? null, null, 191, 'kompetisi');

        $competition = DB::transaction(function () use ($request, $data, $standalone): Competition {
            if ($standalone) {
                $event = new Event([
                    'name' => $data['name'],
                    'slug' => SlugGenerator::unique('events', $data['name'], fallback: 'event'),
                    'starts_on' => $data['starts_on'],
                    'ends_on' => $data['ends_on'] ?? $data['starts_on'],
                ]);
                $event->created_by = $request->user()->id;
                $event->save();
                $this->audit($request, $event, 'events.create', null, [
                    'status' => $event->status,
                    'changed_fields' => array_keys($event->getAttributes()),
                ]);

                $data['event_id'] = $event->id;
                unset($data['starts_on'], $data['ends_on']);
            }

            $competition = Competition::create($data);
            $competition->load('sport');

            $ruleSet = CompetitionRuleSet::create($this->defaultRuleSetAttributes($competition, $request->user()->id));
            $competition->forceFill(['active_rule_set_id' => $ruleSet->id])->save();

            $this->audit($request, $competition, 'competition.created', null, [
                'event_id' => $competition->event_id,
                'sport_id' => $competition->sport_id,
                'status' => $competition->status,
                'format' => $competition->format,
                'active_rule_set_id' => $ruleSet->id,
            ]);

            return $competition;
        });

        if ($standalone && $user->hasPermission('events.view')) {
            $request->session()->put(AdminEventContext::SESSION_KEY, $competition->event_id);
        }

        return to_route('internal.competitions.structure', $competition)
            ->with('status', $standalone
                ? 'Kompetisi mandiri berhasil dibuat. Publikasikan event dari menu Event agar kompetisi bisa tampil ke publik.'
                : 'Kompetisi berhasil ditambahkan.')
            ->with('competition_created', true);
    }

    private function canCreateStandalone(User $user): bool
    {
        return $user->hasPermission('competitions.create') && CoreAccess::allows($user, 'events', 'create');
    }

    public function edit(Request $request, Competition $competition): View
    {
        $user = $request->user();
        abort_unless(CompetitionAccess::allowsEvent($user, $competition->event_id, 'update'), 403);

        abort_if($competition->status === 'archived', 403);

        $events = CompetitionAccess::eventsQuery($user, 'update')
            ->orderByDesc('id')
            ->get();

        if ($competition->event && $competition->event->status === 'archived' && ! $events->contains('id', $competition->event_id)) {
            $events->prepend($competition->event);
        }

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.competitions.edit', [
            'title' => 'Edit Kompetisi',
            'competition' => $competition,
            'events' => $events,
            'sports' => $sports,
        ]);
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $user = $request->user();
        abort_unless(CompetitionAccess::allowsEvent($user, $competition->event_id, 'update'), 403);

        if ($request->filled('event_id') && is_numeric($request->input('event_id'))) {
            abort_unless(CompetitionAccess::allowsEvent($user, (int) $request->input('event_id'), 'update'), 403);
        }

        $data = $request->validate([
            'event_id' => [
                'required',
                'integer',
                Rule::exists('events', 'id')->where(fn ($query) => $query->where('status', '!=', 'archived')->orWhere('id', $competition->event_id)),
            ],
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:competitions,slug,'.$competition->id],
            'description' => ['nullable', 'string', 'max:1000'],
            'format' => ['required', 'in:group_stage,knockout,league'],
            'status' => ['required', 'in:draft,registration_open,ongoing,completed'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after:registration_opens_at'],
        ]);

        abort_unless(CompetitionAccess::allowsEvent($user, (int) $data['event_id'], 'update'), 403);

        $data['slug'] = SlugGenerator::unique('competitions', $data['name'], $data['slug'] ?? null, $competition->id, 191, 'kompetisi');

        DB::transaction(function () use ($request, $competition, $data): void {
            $competition = Competition::lockForUpdate()->findOrFail($competition->id);
            abort_if($competition->status === 'archived', 403);
            abort_unless(CompetitionAccess::allowsEvent($request->user(), $competition->event_id, 'update'), 403);

            $before = [
                'event_id' => $competition->event_id,
                'sport_id' => $competition->sport_id,
                'status' => $competition->status,
                'format' => $competition->format,
            ];

            $competition->update($data);

            $this->audit($request, $competition, 'competition.updated', $before, [
                'event_id' => $competition->event_id,
                'sport_id' => $competition->sport_id,
                'status' => $competition->status,
                'format' => $competition->format,
            ]);
        });

        return to_route('internal.competitions.index')
            ->with('status', 'Kompetisi berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultRuleSetAttributes(Competition $competition, int $actorId): array
    {
        $sportCode = $competition->sport?->code;
        $isVolleyball = $sportCode === 'volleyball' || $competition->sport?->scoring_model === 'set_based';

        if ($isVolleyball) {
            return [
                'competition_id' => $competition->id,
                'version' => 1,
                'status' => 'active',
                'points_for_win' => 3,
                'points_for_draw' => 0,
                'points_for_loss' => 0,
                'tiebreaker_order' => ['points', 'won', 'set_ratio', 'point_ratio'],
                'sport_config' => [
                    'best_of' => 5,
                    'points_per_set' => 25,
                    'deciding_set_points' => 15,
                    'minimum_point_difference' => 2,
                    'points_for_win_straight' => 3,
                    'points_for_loss_straight' => 0,
                    'points_for_win_decider' => 2,
                    'points_for_loss_decider' => 1,
                ],
                'created_by' => $actorId,
            ];
        }

        return [
            'competition_id' => $competition->id,
            'version' => 1,
            'status' => 'active',
            'points_for_win' => 3,
            'points_for_draw' => 1,
            'points_for_loss' => 0,
            'tiebreaker_order' => ['points', 'goal_difference', 'goals_for'],
            'sport_config' => [
                'periods' => 2,
                'period_minutes' => $sportCode === 'futsal' ? 20 : 45,
            ],
            'created_by' => $actorId,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function audit(Request $request, Competition|Event $subject, string $action, ?array $before, array $after): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $subject instanceof Event ? $subject->id : $subject->event_id,
            'action' => $action,
            'subject_type' => $subject instanceof Event ? 'events' : 'competition',
            'subject_id' => $subject->id,
            'before_data' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }
}
