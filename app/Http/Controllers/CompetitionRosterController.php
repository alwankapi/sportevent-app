<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionRoster;
use App\Models\GroupTeam;
use App\Models\Player;
use App\Models\Team;
use App\Models\TeamCompetition;
use App\Models\TeamRegistrationSubmission;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CompetitionRosterController extends Controller
{
    public function index(Request $request, Competition $competition): View
    {
        $this->authorizeView($request, $competition);

        $teamQuery = trim((string) $request->query('team_q', ''));
        $playerQuery = trim((string) $request->query('player_q', ''));

        $competition->load([
            'event',
            'sport',
            'teamCompetitions' => fn ($query) => $query
                ->with(['team', 'rosters' => fn ($rosters) => $rosters->with('player')->orderBy('jersey_number')])
                ->orderBy('id'),
        ]);

        $enrolledTeamIds = $competition->teamCompetitions->pluck('team_id')->all();
        $enrolledPlayerIds = CompetitionRoster::where('competition_id', $competition->id)
            ->pluck('player_id')
            ->all();

        $availableTeams = Team::query()
            ->where('status', 'active')
            ->when($enrolledTeamIds !== [], fn ($query) => $query->whereNotIn('id', $enrolledTeamIds))
            ->when($teamQuery !== '', fn ($query) => $query->where(function ($q) use ($teamQuery): void {
                $q->where('name', 'like', '%'.$teamQuery.'%')
                    ->orWhere('city', 'like', '%'.$teamQuery.'%');
            }))
            ->orderBy('name')
            ->limit(50)
            ->get();

        $availablePlayers = Player::query()
            ->where('status', 'active')
            ->when($enrolledPlayerIds !== [], fn ($query) => $query->whereNotIn('id', $enrolledPlayerIds))
            ->when($playerQuery !== '', fn ($query) => $query->where('full_name', 'like', '%'.$playerQuery.'%'))
            ->orderBy('full_name')
            ->limit(50)
            ->get();

        $sportCode = $competition->sport?->code ?? 'default';
        $positions = config('registration.positions.'.$sportCode, config('registration.positions.default', []));

        $teamCompetitions = $competition->teamCompetitions;
        $totalTeams = $teamCompetitions->count();
        $totalActivePlayers = $teamCompetitions->sum(
            fn (TeamCompetition $teamCompetition): int => $teamCompetition->rosters->where('status', 'active')->count(),
        );
        $emptyTeamsCount = $teamCompetitions->filter(
            fn (TeamCompetition $teamCompetition): bool => $teamCompetition->rosters->isEmpty(),
        )->count();
        $withdrawnTeamsCount = $teamCompetitions->where('status', 'withdrawn')->count();
        $teamDeleteBlockReasons = $this->teamDeleteBlockReasons($competition, $teamCompetitions->pluck('id')->all());

        $preferredTeamId = (int) ($request->old('team_competition_id')
            ?: $request->session()->get('selected_team_id')
            ?: $request->query('team', 0));
        $selectedTeamId = $teamCompetitions->contains('id', $preferredTeamId)
            ? $preferredTeamId
            : $teamCompetitions->first()?->id;

        return view('admin.competitions.roster', [
            'title' => 'Tim & Daftar Pemain · '.$competition->name,
            'competition' => $competition,
            'availableTeams' => $availableTeams,
            'availablePlayers' => $availablePlayers,
            'positions' => $positions,
            'teamQuery' => $teamQuery,
            'playerQuery' => $playerQuery,
            'totalTeams' => $totalTeams,
            'totalActivePlayers' => $totalActivePlayers,
            'emptyTeamsCount' => $emptyTeamsCount,
            'withdrawnTeamsCount' => $withdrawnTeamsCount,
            'teamDeleteBlockReasons' => $teamDeleteBlockReasons,
            'selectedTeamId' => $selectedTeamId,
            'canManage' => $this->canManage($request, $competition),
            'canViewRegistrations' => CompetitionAccess::allowsEventPermission($request->user(), $competition->event_id, 'registrations.view')
                || $request->user()->hasPermission('registrations.view'),
        ]);
    }

    public function storeTeam(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeManage($request, $competition);

        $request->merge([
            'team_name' => $request->filled('team_name') ? trim((string) $request->input('team_name')) : null,
            'city' => $request->filled('city') ? trim((string) $request->input('city')) : null,
        ]);

        $data = $request->validate([
            'team_id' => ['required_without:team_name', 'nullable', 'integer', Rule::exists('teams', 'id')->where('status', 'active')],
            'team_name' => ['required_without:team_id', 'nullable', 'string', 'min:2', 'max:160'],
            'city' => ['nullable', 'string', 'max:120'],
            'seed_number' => ['nullable', 'integer', 'between:1,65535'],
        ]);

        $teamCompetition = DB::transaction(function () use ($request, $competition, $data): TeamCompetition {
            if (! empty($data['team_id'])) {
                $team = Team::whereKey((int) $data['team_id'])
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->firstOrFail();
                $errorKey = 'team_id';
            } else {
                $teamName = (string) $data['team_name'];
                $team = Team::query()
                    ->where('status', 'active')
                    ->whereRaw('LOWER(name) = ?', [Str::lower($teamName)])
                    ->lockForUpdate()
                    ->first();

                if (! $team) {
                    $team = Team::create([
                        'name' => $teamName,
                        'slug' => $this->uniqueTeamSlug($teamName),
                        'city' => $data['city'] ?: null,
                        'status' => 'active',
                    ]);
                } elseif (! empty($data['city']) && ! $team->city) {
                    $team->update(['city' => $data['city']]);
                }

                $errorKey = 'team_name';
            }

            $exists = TeamCompetition::where('competition_id', $competition->id)
                ->where('team_id', $team->id)
                ->lockForUpdate()
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([$errorKey => 'Tim ini sudah terdaftar pada kompetisi ini.']);
            }

            $teamCompetition = TeamCompetition::create([
                'competition_id' => $competition->id,
                'team_id' => $team->id,
                'status' => 'approved',
                'seed_number' => $data['seed_number'] ?? null,
                'registered_at' => now(),
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $this->audit($request, $competition, 'competition.team.enrolled', 'team_competition', $teamCompetition->id, null, [
                'competition_id' => $competition->id,
                'team_id' => $teamCompetition->team_id,
                'status' => $teamCompetition->status,
            ]);

            return $teamCompetition;
        });

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Tim berhasil ditambahkan ke kompetisi.')
            ->with('selected_team_id', $teamCompetition->id);
    }

    public function updateTeam(Request $request, Competition $competition, TeamCompetition $teamCompetition): RedirectResponse
    {
        abort_unless($teamCompetition->competition_id === $competition->id, 404);
        $this->authorizeManage($request, $competition);

        $request->session()->flash('selected_team_id', $teamCompetition->id);

        $request->merge([
            'team_name' => $request->filled('team_name') ? trim((string) $request->input('team_name')) : null,
            'organization_name' => $request->filled('organization_name') ? trim((string) $request->input('organization_name')) : null,
            'city' => $request->filled('city') ? trim((string) $request->input('city')) : null,
            'manager_name' => $request->filled('manager_name') ? trim((string) $request->input('manager_name')) : null,
            'contact_phone' => $request->filled('contact_phone') ? trim((string) $request->input('contact_phone')) : null,
            'contact_email' => $request->filled('contact_email') ? trim((string) $request->input('contact_email')) : null,
        ]);

        $data = $request->validate([
            'team_name' => ['required', 'string', 'min:2', 'max:160'],
            'organization_name' => ['nullable', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'regex:/^[+]?[0-9 ()-]{8,30}$/', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'seed_number' => ['nullable', 'integer', 'between:1,65535'],
            'status' => ['sometimes', 'required', Rule::in(['approved', 'active', 'withdrawn'])],
            'team_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'team_name.required' => 'Nama tim wajib diisi.',
            'team_name.min' => 'Nama tim minimal 2 karakter.',
            'team_name.max' => 'Nama tim maksimal 160 karakter.',
            'contact_phone.regex' => 'Nomor telepon/WA harus terdiri dari 8 sampai 30 karakter angka, spasi, tanda hubung, kurung, atau +.',
            'contact_email.email' => 'Format alamat email kontak tidak valid.',
            'seed_number.integer' => 'Nomor seed harus berupa angka bulat.',
            'seed_number.between' => 'Nomor seed harus bernilai antara 1 sampai 65535.',
            'status.in' => 'Status kepesertaan tim tidak valid.',
            'team_logo.image' => 'Logo tim harus berupa gambar yang valid.',
            'team_logo.mimes' => 'Format logo tim harus JPG, PNG, atau WebP.',
            'team_logo.max' => 'Ukuran logo tim maksimal 2 MB.',
            'team_logo.dimensions' => 'Dimensi logo tim maksimal 4096 × 4096 piksel.',
        ]);

        $newLogoPath = null;
        $oldLogoToDelete = null;
        $updatedTeamId = null;
        $finalLogoPath = null;

        try {
            if ($request->hasFile('team_logo')) {
                $stored = $request->file('team_logo')->store('registration-logos', 'local');
                if ($stored === false) {
                    throw new \RuntimeException('Logo tim gagal disimpan.');
                }
                $newLogoPath = $stored;
            }

            DB::transaction(function () use (
                $request,
                $competition,
                $teamCompetition,
                $data,
                $newLogoPath,
                &$oldLogoToDelete,
                &$updatedTeamId,
                &$finalLogoPath,
            ): void {
                $lockedTeamCompetition = TeamCompetition::whereKey($teamCompetition->id)
                    ->where('competition_id', $competition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedTeam = Team::whereKey($lockedTeamCompetition->team_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $duplicateInCompetition = TeamCompetition::where('competition_id', $competition->id)
                    ->whereKeyNot($lockedTeamCompetition->id)
                    ->whereHas('team', fn ($query) => $query->whereRaw('LOWER(name) = ?', [Str::lower((string) $data['team_name'])]))
                    ->exists();

                if ($duplicateInCompetition) {
                    throw ValidationException::withMessages([
                        'team_name' => 'Nama tim ini sudah digunakan oleh tim lain pada kompetisi ini.',
                    ]);
                }

                $before = [
                    'name' => $lockedTeam->name,
                    'organization_name' => $lockedTeam->organization_name,
                    'city' => $lockedTeam->city,
                    'status' => $lockedTeamCompetition->status,
                    'seed_number' => $lockedTeamCompetition->seed_number,
                    'has_logo' => filled($lockedTeam->logo_path),
                    'has_manager' => filled($lockedTeam->manager_name),
                    'has_contact_phone' => filled($lockedTeam->contact_phone),
                    'has_contact_email' => filled($lockedTeam->contact_email),
                ];

                $teamUpdates = [
                    'name' => $data['team_name'],
                    'organization_name' => $data['organization_name'] ?? null,
                    'city' => $data['city'] ?? null,
                    'manager_name' => $data['manager_name'] ?? null,
                    'contact_phone' => $data['contact_phone'] ?? null,
                    'contact_email' => $data['contact_email'] ?? null,
                ];

                if ($newLogoPath !== null) {
                    if ($lockedTeam->logo_path && $lockedTeam->logo_path !== $newLogoPath) {
                        $oldLogoToDelete = $lockedTeam->logo_path;
                    }
                    $teamUpdates['logo_path'] = $newLogoPath;
                } elseif ($request->boolean('remove_logo') && $lockedTeam->logo_path !== null) {
                    $oldLogoToDelete = $lockedTeam->logo_path;
                    $teamUpdates['logo_path'] = null;
                }

                $lockedTeam->update($teamUpdates);
                $teamCompetitionUpdates = [
                    'seed_number' => $data['seed_number'] ?? null,
                ];
                if (array_key_exists('status', $data)) {
                    $teamCompetitionUpdates['status'] = $data['status'];
                }
                $lockedTeamCompetition->update($teamCompetitionUpdates);

                $updatedTeamId = $lockedTeam->id;
                $finalLogoPath = $lockedTeam->logo_path;

                $this->audit($request, $competition, 'competition.team.updated', 'team_competition', $lockedTeamCompetition->id, $before, [
                    'name' => $lockedTeam->name,
                    'organization_name' => $lockedTeam->organization_name,
                    'city' => $lockedTeam->city,
                    'status' => $lockedTeamCompetition->status,
                    'seed_number' => $lockedTeamCompetition->seed_number,
                    'has_logo' => filled($lockedTeam->logo_path),
                    'has_manager' => filled($lockedTeam->manager_name),
                    'has_contact_phone' => filled($lockedTeam->contact_phone),
                    'has_contact_email' => filled($lockedTeam->contact_email),
                ]);
            });
        } catch (Throwable $exception) {
            if ($newLogoPath !== null) {
                Storage::disk('local')->delete($newLogoPath);
            }

            throw $exception;
        }

        if ($oldLogoToDelete !== null && $oldLogoToDelete !== $finalLogoPath) {
            $usedBySubmission = DB::table('team_registration_submissions')
                ->where('logo_path', $oldLogoToDelete)
                ->exists();
            $usedByOtherTeam = Team::where('logo_path', $oldLogoToDelete)
                ->when($updatedTeamId !== null, fn ($query) => $query->whereKeyNot($updatedTeamId))
                ->exists();

            if (! $usedBySubmission && ! $usedByOtherTeam) {
                Storage::disk('local')->delete($oldLogoToDelete);
            }
        }

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Profil tim berhasil diperbarui.')
            ->with('selected_team_id', $teamCompetition->id);
    }

    public function destroyTeam(Request $request, Competition $competition, TeamCompetition $teamCompetition): RedirectResponse
    {
        abort_unless($teamCompetition->competition_id === $competition->id, 404);
        $this->authorizeManage($request, $competition);

        $request->session()->flash('selected_team_id', $teamCompetition->id);

        $request->validate([
            'confirm_delete_team' => ['accepted'],
        ], [
            'confirm_delete_team.accepted' => 'Centang konfirmasi penghapusan tim terlebih dahulu.',
        ]);

        $rosterDocPathsToCheck = [];
        $deletedTeamName = '';

        DB::transaction(function () use (
            $request,
            $competition,
            $teamCompetition,
            &$rosterDocPathsToCheck,
            &$deletedTeamName,
        ): void {
            $lockedTeamCompetition = TeamCompetition::whereKey($teamCompetition->id)
                ->where('competition_id', $competition->id)
                ->with('team')
                ->lockForUpdate()
                ->firstOrFail();

            $rosters = CompetitionRoster::where('team_competition_id', $lockedTeamCompetition->id)
                ->lockForUpdate()
                ->get(['id', 'photo_path', 'ktp_path']);
            $rosterIds = $rosters->pluck('id')->all();

            $hasMatches = DB::table('matches')
                ->where('home_team_competition_id', $lockedTeamCompetition->id)
                ->orWhere('away_team_competition_id', $lockedTeamCompetition->id)
                ->orWhere('winner_team_competition_id', $lockedTeamCompetition->id)
                ->exists();

            if ($hasMatches) {
                throw ValidationException::withMessages([
                    'delete_team' => 'Tim tidak dapat dihapus karena sudah tercantum pada jadwal atau hasil pertandingan. Ubah status tim menjadi Mundur untuk menjaga riwayat.',
                ]);
            }

            $hasLineups = DB::table('match_lineups')
                ->where('team_competition_id', $lockedTeamCompetition->id)
                ->exists()
                || DB::table('match_lineup_players')
                    ->where('team_competition_id', $lockedTeamCompetition->id)
                    ->when($rosterIds !== [], fn ($query) => $query->orWhereIn('competition_roster_id', $rosterIds))
                    ->exists();

            if ($hasLineups) {
                throw ValidationException::withMessages([
                    'delete_team' => 'Tim tidak dapat dihapus karena sudah memiliki riwayat Susunan Pemain (DSP). Ubah status tim menjadi Mundur untuk menjaga riwayat.',
                ]);
            }

            $hasMatchActivity = DB::table('match_events')
                ->where('team_competition_id', $lockedTeamCompetition->id)
                ->when($rosterIds !== [], fn ($query) => $query
                    ->orWhereIn('competition_roster_id', $rosterIds)
                    ->orWhereIn('related_roster_id', $rosterIds))
                ->exists()
                || DB::table('match_sets')
                    ->where('winner_team_competition_id', $lockedTeamCompetition->id)
                    ->exists();

            if ($hasMatchActivity) {
                throw ValidationException::withMessages([
                    'delete_team' => 'Tim tidak dapat dihapus karena sudah memiliki catatan skor atau kejadian pertandingan. Ubah status tim menjadi Mundur untuk menjaga riwayat.',
                ]);
            }

            foreach ($rosters as $roster) {
                if ($roster->photo_path) {
                    $rosterDocPathsToCheck[] = $roster->photo_path;
                }
                if ($roster->ktp_path) {
                    $rosterDocPathsToCheck[] = $roster->ktp_path;
                }
            }

            $deletedTeamName = (string) ($lockedTeamCompetition->team?->name ?? 'Tim');
            $groupPlacementsRemoved = GroupTeam::where('team_competition_id', $lockedTeamCompetition->id)->delete();

            if ($rosterIds !== []) {
                DB::table('submission_players')
                    ->whereIn('approved_competition_roster_id', $rosterIds)
                    ->update(['approved_competition_roster_id' => null]);

                CompetitionRoster::whereIn('id', $rosterIds)->delete();
            }

            TeamRegistrationSubmission::where('approved_team_competition_id', $lockedTeamCompetition->id)
                ->update(['approved_team_competition_id' => null]);

            $before = [
                'competition_id' => $competition->id,
                'team_id' => $lockedTeamCompetition->team_id,
                'team_name' => $deletedTeamName,
                'status' => $lockedTeamCompetition->status,
                'seed_number' => $lockedTeamCompetition->seed_number,
                'roster_count' => count($rosterIds),
                'group_placements_removed' => $groupPlacementsRemoved,
            ];

            $subjectId = $lockedTeamCompetition->id;
            $lockedTeamCompetition->delete();

            $this->audit($request, $competition, 'competition.team.removed', 'team_competition', $subjectId, $before, [
                'removed' => true,
            ]);
        });

        foreach (array_unique($rosterDocPathsToCheck) as $docPath) {
            $stillUsedBySubmission = DB::table('submission_players')
                ->where('photo_path', $docPath)
                ->orWhere('ktp_path', $docPath)
                ->exists();
            $stillUsedByRoster = CompetitionRoster::where('photo_path', $docPath)
                ->orWhere('ktp_path', $docPath)
                ->exists();

            if (! $stillUsedBySubmission && ! $stillUsedByRoster) {
                Storage::disk('local')->delete($docPath);
            }
        }

        $request->session()->forget('selected_team_id');

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Tim '.$deletedTeamName.' berhasil dihapus dari kompetisi.');
    }

    public function teamLogo(Request $request, Competition $competition, TeamCompetition $teamCompetition): StreamedResponse
    {
        abort_unless($teamCompetition->competition_id === $competition->id, 404);
        $this->authorizeView($request, $competition);

        $path = $teamCompetition->team?->logo_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeRoster(Request $request, Competition $competition): RedirectResponse
    {
        $this->authorizeManage($request, $competition);

        $request->merge([
            'jersey_number' => strtoupper(trim((string) $request->input('jersey_number', ''))),
            'player_name' => $request->filled('player_name') ? trim((string) $request->input('player_name')) : null,
            'nik' => $request->filled('nik') ? preg_replace('/\D/', '', (string) $request->input('nik')) : null,
        ]);

        $data = $request->validate([
            'team_competition_id' => [
                'required',
                'integer',
                Rule::exists('team_competitions', 'id')->where('competition_id', $competition->id),
            ],
            'player_id' => ['required_without:player_name', 'nullable', 'integer', Rule::exists('players', 'id')->where('status', 'active')],
            'player_name' => ['required_without:player_id', 'nullable', 'string', 'min:2', 'max:160'],
            'nik' => ['required_without:player_id', 'nullable', 'string', 'regex:/^[0-9]{16}$/'],
            'photo' => ['required_without:player_id', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'ktp' => ['required_without:player_id', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'jersey_number' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/'],
            'position' => ['required', 'string', 'max:60'],
            'is_captain' => ['nullable', 'boolean'],
        ], [
            'nik.required_without' => 'Isi NIK pemain (16 digit).',
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'photo.required_without' => 'Unggah pas foto pemain.',
            'photo.image' => 'Pas foto harus berupa gambar yang valid.',
            'photo.mimes' => 'Format pas foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran pas foto maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi pas foto maksimal 4096 × 4096 piksel.',
            'ktp.required_without' => 'Unggah foto KTP pemain.',
            'ktp.image' => 'Foto KTP harus berupa gambar yang valid.',
            'ktp.mimes' => 'Format foto KTP harus JPG, PNG, atau WebP.',
            'ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
            'ktp.dimensions' => 'Dimensi foto KTP maksimal 4096 × 4096 piksel.',
        ]);

        $storedPaths = [];
        $photoPath = null;
        $ktpPath = null;

        try {
            if ($request->hasFile('photo')) {
                $stored = $request->file('photo')->store('registration-players', 'local');
                if ($stored === false) {
                    throw new \RuntimeException('Pas foto pemain gagal disimpan.');
                }
                $photoPath = $stored;
                $storedPaths[] = $stored;
            }

            if ($request->hasFile('ktp')) {
                $stored = $request->file('ktp')->store('registration-players', 'local');
                if ($stored === false) {
                    throw new \RuntimeException('Foto KTP pemain gagal disimpan.');
                }
                $ktpPath = $stored;
                $storedPaths[] = $stored;
            }

            DB::transaction(function () use ($request, $competition, $data, $photoPath, $ktpPath): void {
                $teamCompetition = TeamCompetition::whereKey($data['team_competition_id'])
                    ->where('competition_id', $competition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($teamCompetition->status, ['approved', 'active'], true)) {
                    throw ValidationException::withMessages(['team_competition_id' => 'Status tim tidak mengizinkan penambahan pemain.']);
                }

                if (! empty($data['player_id'])) {
                    $player = Player::whereKey((int) $data['player_id'])
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->firstOrFail();
                    $errorKey = 'player_id';
                } else {
                    $playerName = (string) $data['player_name'];
                    $player = Player::query()
                        ->where('status', 'active')
                        ->whereRaw('LOWER(full_name) = ?', [Str::lower($playerName)])
                        ->lockForUpdate()
                        ->first();

                    if (! $player) {
                        $player = Player::create([
                            'full_name' => $playerName,
                            'status' => 'active',
                        ]);
                    }

                    $errorKey = 'player_name';
                }

                $duplicatePlayer = CompetitionRoster::where('competition_id', $competition->id)
                    ->where('player_id', $player->id)
                    ->lockForUpdate()
                    ->exists();

                if ($duplicatePlayer) {
                    throw ValidationException::withMessages([$errorKey => 'Pemain ini sudah terdaftar pada kompetisi ini (tidak boleh aktif di lebih dari satu tim).']);
                }

                $duplicateJersey = CompetitionRoster::where('team_competition_id', $teamCompetition->id)
                    ->where('jersey_number', $data['jersey_number'])
                    ->lockForUpdate()
                    ->exists();

                if ($duplicateJersey) {
                    throw ValidationException::withMessages(['jersey_number' => 'Nomor punggung sudah digunakan oleh pemain lain di tim ini.']);
                }

                $isCaptain = (bool) ($data['is_captain'] ?? false);
                if ($isCaptain) {
                    CompetitionRoster::where('team_competition_id', $teamCompetition->id)
                        ->where('is_captain', true)
                        ->update(['is_captain' => false]);
                }

                $roster = CompetitionRoster::create([
                    'competition_id' => $competition->id,
                    'team_competition_id' => $teamCompetition->id,
                    'player_id' => $player->id,
                    'jersey_number' => $data['jersey_number'],
                    'position' => trim($data['position']),
                    'is_captain' => $isCaptain,
                    'status' => 'active',
                    'registered_on' => now()->toDateString(),
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'nik' => $data['nik'] ?? null,
                    'photo_path' => $photoPath,
                    'ktp_path' => $ktpPath,
                ]);

                $this->audit($request, $competition, 'competition.roster.added', 'competition_roster', $roster->id, null, [
                    'competition_id' => $competition->id,
                    'team_competition_id' => $teamCompetition->id,
                    'player_id' => $roster->player_id,
                    'jersey_number' => $roster->jersey_number,
                    'status' => $roster->status,
                    'has_photo' => filled($roster->photo_path),
                    'has_ktp' => filled($roster->ktp_path),
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Pemain berhasil ditambahkan ke daftar pemain tim.')
            ->with('selected_team_id', (int) $data['team_competition_id']);
    }

    public function updateRoster(Request $request, Competition $competition, CompetitionRoster $roster): RedirectResponse
    {
        abort_unless($roster->competition_id === $competition->id, 404);
        $this->authorizeManage($request, $competition);

        $request->session()->flash('selected_team_id', $roster->team_competition_id);

        $request->merge([
            'jersey_number' => strtoupper(trim((string) $request->input('jersey_number', ''))),
            'nik' => $request->filled('nik') ? preg_replace('/\D/', '', (string) $request->input('nik')) : null,
        ]);

        $data = $request->validate([
            'jersey_number' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9-]+$/'],
            'position' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::in(['active', 'suspended', 'released'])],
            'is_captain' => ['nullable', 'boolean'],
            'nik' => ['nullable', 'string', 'regex:/^[0-9]{16}$/'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'photo.image' => 'Pas foto harus berupa gambar yang valid.',
            'photo.mimes' => 'Format pas foto harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran pas foto maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi pas foto maksimal 4096 × 4096 piksel.',
            'ktp.image' => 'Foto KTP harus berupa gambar yang valid.',
            'ktp.mimes' => 'Format foto KTP harus JPG, PNG, atau WebP.',
            'ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
            'ktp.dimensions' => 'Dimensi foto KTP maksimal 4096 × 4096 piksel.',
        ]);

        $storedPaths = [];
        $oldPathsToDelete = [];
        $newPhotoPath = null;
        $newKtpPath = null;

        try {
            if ($request->hasFile('photo')) {
                $stored = $request->file('photo')->store('registration-players', 'local');
                if ($stored === false) {
                    throw new \RuntimeException('Pas foto pemain gagal disimpan.');
                }
                $newPhotoPath = $stored;
                $storedPaths[] = $stored;
            }

            if ($request->hasFile('ktp')) {
                $stored = $request->file('ktp')->store('registration-players', 'local');
                if ($stored === false) {
                    throw new \RuntimeException('Foto KTP pemain gagal disimpan.');
                }
                $newKtpPath = $stored;
                $storedPaths[] = $stored;
            }

            DB::transaction(function () use ($request, $competition, $roster, $data, $newPhotoPath, $newKtpPath, &$oldPathsToDelete): void {
                $lockedRoster = CompetitionRoster::whereKey($roster->id)
                    ->where('competition_id', $competition->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $duplicateJersey = CompetitionRoster::where('team_competition_id', $lockedRoster->team_competition_id)
                    ->where('jersey_number', $data['jersey_number'])
                    ->whereKeyNot($lockedRoster->id)
                    ->lockForUpdate()
                    ->exists();

                if ($duplicateJersey) {
                    throw ValidationException::withMessages(['jersey_number' => 'Nomor punggung sudah digunakan oleh pemain lain di tim ini.']);
                }

                $before = [
                    'jersey_number' => $lockedRoster->jersey_number,
                    'position' => $lockedRoster->position,
                    'status' => $lockedRoster->status,
                    'is_captain' => $lockedRoster->is_captain,
                    'has_photo' => filled($lockedRoster->photo_path),
                    'has_ktp' => filled($lockedRoster->ktp_path),
                ];

                $isCaptain = $data['status'] === 'released' ? false : (bool) ($data['is_captain'] ?? false);
                if ($isCaptain) {
                    CompetitionRoster::where('team_competition_id', $lockedRoster->team_competition_id)
                        ->whereKeyNot($lockedRoster->id)
                        ->where('is_captain', true)
                        ->update(['is_captain' => false]);
                }

                $updates = [
                    'jersey_number' => $data['jersey_number'],
                    'position' => trim($data['position']),
                    'status' => $data['status'],
                    'is_captain' => $isCaptain,
                ];

                if (! empty($data['nik'])) {
                    $updates['nik'] = $data['nik'];
                }

                if ($newPhotoPath !== null) {
                    if ($lockedRoster->photo_path && $lockedRoster->photo_path !== $newPhotoPath) {
                        $oldPathsToDelete[] = $lockedRoster->photo_path;
                    }
                    $updates['photo_path'] = $newPhotoPath;
                }

                if ($newKtpPath !== null) {
                    if ($lockedRoster->ktp_path && $lockedRoster->ktp_path !== $newKtpPath) {
                        $oldPathsToDelete[] = $lockedRoster->ktp_path;
                    }
                    $updates['ktp_path'] = $newKtpPath;
                }

                $lockedRoster->update($updates);

                $this->audit($request, $competition, 'competition.roster.updated', 'competition_roster', $lockedRoster->id, $before, [
                    'jersey_number' => $lockedRoster->jersey_number,
                    'position' => $lockedRoster->position,
                    'status' => $lockedRoster->status,
                    'is_captain' => $lockedRoster->is_captain,
                    'has_photo' => filled($lockedRoster->photo_path),
                    'has_ktp' => filled($lockedRoster->ktp_path),
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        foreach ($oldPathsToDelete as $oldPath) {
            $stillUsed = DB::table('submission_players')
                ->where('photo_path', $oldPath)
                ->orWhere('ktp_path', $oldPath)
                ->exists();

            if (! $stillUsed) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return to_route('internal.competitions.roster.index', $competition)
            ->with('status', 'Data pemain berhasil diperbarui.')
            ->with('selected_team_id', $roster->team_competition_id);
    }

    public function playerDocument(Request $request, Competition $competition, CompetitionRoster $roster, string $document): StreamedResponse
    {
        abort_unless($roster->competition_id === $competition->id, 404);
        $this->authorizeView($request, $competition);
        abort_unless(in_array($document, ['photo', 'ktp'], true), 404);

        $path = $roster->getAttribute($document.'_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Map team_competition_id => human-readable reason why permanent deletion is blocked.
     *
     * @param  array<int, int>  $teamCompetitionIds
     * @return array<int, string>
     */
    private function teamDeleteBlockReasons(Competition $competition, array $teamCompetitionIds): array
    {
        if ($teamCompetitionIds === []) {
            return [];
        }

        $reasons = [];

        $matchRows = DB::table('matches')
            ->where('competition_id', $competition->id)
            ->where(function ($query) use ($teamCompetitionIds): void {
                $query->whereIn('home_team_competition_id', $teamCompetitionIds)
                    ->orWhereIn('away_team_competition_id', $teamCompetitionIds)
                    ->orWhereIn('winner_team_competition_id', $teamCompetitionIds);
            })
            ->get(['home_team_competition_id', 'away_team_competition_id', 'winner_team_competition_id']);

        foreach ($matchRows as $row) {
            foreach (['home_team_competition_id', 'away_team_competition_id', 'winner_team_competition_id'] as $col) {
                $id = $row->$col !== null ? (int) $row->$col : null;
                if ($id !== null && in_array($id, $teamCompetitionIds, true)) {
                    $reasons[$id] = 'Tim sudah tercantum pada jadwal atau hasil pertandingan. Ubah status kepesertaan menjadi Mundur untuk menjaga riwayat.';
                }
            }
        }

        $remaining = array_values(array_diff($teamCompetitionIds, array_keys($reasons)));
        if ($remaining !== []) {
            $lineupTeamIds = DB::table('match_lineups')
                ->whereIn('team_competition_id', $remaining)
                ->distinct()
                ->pluck('team_competition_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach ($lineupTeamIds as $id) {
                $reasons[$id] = 'Tim sudah memiliki riwayat Susunan Pemain (DSP). Ubah status kepesertaan menjadi Mundur untuk menjaga riwayat.';
            }
        }

        $remaining = array_values(array_diff($teamCompetitionIds, array_keys($reasons)));
        if ($remaining !== []) {
            $eventTeamIds = DB::table('match_events')
                ->whereIn('team_competition_id', $remaining)
                ->distinct()
                ->pluck('team_competition_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $setWinnerTeamIds = DB::table('match_sets')
                ->whereIn('winner_team_competition_id', $remaining)
                ->distinct()
                ->pluck('winner_team_competition_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            foreach (array_unique([...$eventTeamIds, ...$setWinnerTeamIds]) as $id) {
                $reasons[$id] = 'Tim sudah memiliki catatan skor atau kejadian pertandingan. Ubah status kepesertaan menjadi Mundur untuk menjaga riwayat.';
            }
        }

        return $reasons;
    }

    private function uniqueTeamSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tim';
        do {
            $slug = Str::limit($base, 175, '').'-'.Str::lower(Str::random(6));
        } while (Team::where('slug', $slug)->exists());

        return $slug;
    }

    private function canManage(Request $request, Competition $competition): bool
    {
        return CompetitionAccess::allowsEventPermission($request->user(), $competition->event_id, 'rosters.manage')
            || CoreAccess::allows($request->user(), 'events', 'update', $competition->event_id);
    }

    private function authorizeView(Request $request, Competition $competition): void
    {
        abort_unless(
            CompetitionAccess::allowsEventPermission($request->user(), $competition->event_id, 'rosters.view')
                || CoreAccess::allows($request->user(), 'events', 'view', $competition->event_id),
            403,
        );
    }

    private function authorizeManage(Request $request, Competition $competition): void
    {
        abort_unless($this->canManage($request, $competition), 403);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    private function audit(
        Request $request,
        Competition $competition,
        string $action,
        string $subjectType,
        int $subjectId,
        ?array $before,
        array $after,
    ): void {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $competition->event_id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before_data' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }
}
