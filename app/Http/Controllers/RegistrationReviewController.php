<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\EventUserAssignment;
use App\Models\Player;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\TeamRegistrationSubmission;
use App\Support\AdminEventContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationReviewController extends Controller
{
    private const STATUSES = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    public function index(Request $request): View
    {
        $canViewAll = $request->user()->hasPermission('registrations.view');
        abort_unless($canViewAll || $this->assignments($request, 'view')->exists(), 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'competition_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::STATUSES))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ], [
            'q.*' => 'Masukkan nama tim maksimal 160 karakter.',
            'competition_id.*' => 'Pilih kompetisi dari daftar.',
            'status.*' => 'Pilih status dari daftar.',
            'page.*' => 'Nomor halaman tidak valid.',
        ]);

        $activeEventId = AdminEventContext::activeEventId($request->user());
        $query = TeamRegistrationSubmission::query()
            ->whereHas('competition.event', function (Builder $events) use ($request, $activeEventId, $canViewAll): void {
                if ($activeEventId !== null) {
                    $events->whereKey($activeEventId);
                }
                if (! $canViewAll) {
                    $events->whereIn('id', $this->assignments($request, 'view')->select('event_id'));
                }
            });

        $competitions = Competition::query()
            ->whereIn('id', (clone $query)->select('competition_id'))
            ->with('event:id,name')->orderBy('name')->get(['id', 'name', 'event_id']);

        if ($request->filled('competition_id')) {
            $query->where('competition_id', $filters['competition_id']);
        }
        if ($request->filled('q')) {
            $query->whereLike('team_name', '%'.$filters['q'].'%');
        }

        $counts = (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $total = $counts->sum();
        if ($request->filled('status')) {
            $query->where('status', $filters['status']);
            $total = $counts->get($filters['status'], 0);
        }

        $submissions = $query->with('competition.event')->withCount('players')
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(25, total: $total)->appends($filters);

        return view('admin.registrations.index', [
            'title' => 'Pendaftaran Tim',
            'statuses' => self::STATUSES,
            'counts' => $counts,
            'competitions' => $competitions,
            'filters' => $filters,
            'submissions' => $submissions,
        ]);
    }

    public function show(Request $request, TeamRegistrationSubmission $submission): View
    {
        $this->authorizeSubmission($request, $submission);
        $submission->load(['competition.event', 'players', 'approvedTeamCompetition.team']);

        return view('admin.registrations.show', [
            'title' => $submission->team_name.' · Pendaftaran Tim',
            'statuses' => self::STATUSES,
            'submission' => $submission,
            'canReview' => $this->allowsSubmission($request, $submission, 'review'),
        ]);
    }

    public function logo(Request $request, TeamRegistrationSubmission $submission): StreamedResponse
    {
        $this->authorizeSubmission($request, $submission);
        abort_unless($submission->logo_path && Storage::disk('local')->exists($submission->logo_path), 404);

        return Storage::disk('local')->response($submission->logo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function playerDocument(Request $request, TeamRegistrationSubmission $submission, int $player, string $document): StreamedResponse
    {
        $this->authorizeSubmission($request, $submission);
        abort_unless(in_array($document, ['photo', 'ktp'], true), 404);
        $submissionPlayer = $submission->players()->findOrFail($player);
        $path = $submissionPlayer->getAttribute($document.'_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function approve(Request $request, TeamRegistrationSubmission $submission): RedirectResponse
    {
        $this->authorizeSubmission($request, $submission, 'review');
        $request->validate(['review_reason' => ['nullable', 'string', 'min:3', 'max:2000']]);
        $reviewReason = $request->filled('review_reason')
            ? $request->string('review_reason')->trim()->toString()
            : null;

        DB::transaction(function () use ($request, $submission, $reviewReason): void {
            $submission = TeamRegistrationSubmission::query()->with(['players', 'competition'])->lockForUpdate()->findOrFail($submission->id);

            if ($submission->status === 'approved') {
                return;
            }
            abort_unless($submission->status === 'pending', 422);

            $team = Team::query()->whereRaw('LOWER(name) = ?', [Str::lower(trim($submission->team_name))])->first();
            if (! $team) {
                $team = Team::create([
                    'name' => $submission->team_name,
                    'slug' => Str::slug($submission->team_name).'-'.Str::lower(Str::random(6)),
                    'logo_path' => $submission->logo_path,
                    'organization_name' => $submission->organization_name,
                    'city' => $submission->city,
                    'contact_email' => $submission->contact_email,
                    'contact_phone' => $submission->contact_phone,
                    'manager_name' => trim($submission->contact_name),
                    'status' => 'active',
                ]);
            } else {
                $team->update(['manager_name' => trim($submission->contact_name)]);
            }

            $teamCompetition = TeamCompetition::create([
                'competition_id' => $submission->competition_id,
                'team_id' => $team->id,
                'status' => 'approved',
                'registered_at' => now(),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            foreach ($submission->players as $submissionPlayer) {
                $player = Player::query()->whereRaw('LOWER(full_name) = ?', [Str::lower(trim($submissionPlayer->full_name))])->first();
                if (! $player) {
                    $player = Player::create(['full_name' => $submissionPlayer->full_name, 'status' => 'active']);
                }

                $roster = CompetitionRoster::create([
                    'competition_id' => $submission->competition_id,
                    'team_competition_id' => $teamCompetition->id,
                    'player_id' => $player->id,
                    'jersey_number' => $submissionPlayer->jersey_number,
                    'position' => $submissionPlayer->position,
                    'is_starter' => $submissionPlayer->is_starter,
                    'status' => 'active',
                    'registered_on' => now()->toDateString(),
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'nik' => $submissionPlayer->nik,
                    'photo_path' => $submissionPlayer->photo_path,
                    'ktp_path' => $submissionPlayer->ktp_path,
                ]);

                $submissionPlayer->update(['approved_competition_roster_id' => $roster->id]);
            }

            $submission->forceFill([
                'status' => 'approved',
                'approved_team_competition_id' => $teamCompetition->id,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_reason' => $reviewReason,
            ])->save();

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $submission->competition->event_id,
                'action' => 'team_registration_submissions.approved',
                'subject_type' => 'team_registration_submissions',
                'subject_id' => $submission->id,
                'before_data' => json_encode(['status' => 'pending'], JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['status' => 'approved', 'changed_fields' => ['status', 'approved_team_competition_id']], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Pengajuan disetujui dan peserta resmi telah dibuat.');
    }

    public function reject(Request $request, TeamRegistrationSubmission $submission): RedirectResponse
    {
        $this->authorizeSubmission($request, $submission, 'review');
        $request->validate(['review_reason' => ['required', 'string', 'min:3', 'max:2000']]);
        $reviewReason = $request->string('review_reason')->trim()->toString();

        DB::transaction(function () use ($request, $submission, $reviewReason): void {
            $submission = TeamRegistrationSubmission::query()->with('competition')->lockForUpdate()->findOrFail($submission->id);
            if ($submission->status === 'rejected') {
                return;
            }
            abort_unless($submission->status === 'pending', 422);

            $submission->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_reason' => $reviewReason,
            ])->save();

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $submission->competition->event_id,
                'action' => 'team_registration_submissions.rejected',
                'subject_type' => 'team_registration_submissions',
                'subject_id' => $submission->id,
                'before_data' => json_encode(['status' => 'pending'], JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['status' => 'rejected', 'changed_fields' => ['status', 'review_reason']], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return back()->with('status', 'Pengajuan ditolak.');
    }

    private function authorizeSubmission(Request $request, TeamRegistrationSubmission $submission, string $ability = 'view'): void
    {
        abort_unless($this->allowsSubmission($request, $submission, $ability), 403);
    }

    private function allowsSubmission(Request $request, TeamRegistrationSubmission $submission, string $ability): bool
    {
        return $request->user()->hasPermission('registrations.'.$ability)
            || $this->assignments($request, $ability)
                ->where('event_id', $submission->competition->event_id)->exists();
    }

    private function assignments(Request $request, string $ability): Builder
    {
        return EventUserAssignment::query()->where('user_id', $request->user()->id)->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->whereHas('role', fn (Builder $query) => $query->where('scope', 'event')
                ->whereHas('permissions', fn (Builder $permissions) => $permissions->where('code', 'registrations.'.$ability)));
    }
}
