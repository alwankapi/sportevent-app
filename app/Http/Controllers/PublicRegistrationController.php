<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamRegistrationRequest;
use App\Models\Competition;
use App\Models\TeamRegistrationSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PublicRegistrationController extends Controller
{
    public function create(Competition $competition): View
    {
        abort_unless($competition->isRegistrationOpen(), 404);

        return view('public.registration', ['title' => 'Pendaftaran', 'competition' => $competition]);
    }

    public function store(TeamRegistrationRequest $request, Competition $competition): RedirectResponse
    {
        $key = (string) $request->validated('idempotency_key');
        $validated = $request->safe()->except(['idempotency_key', 'privacy_accepted', 'team_logo']);
        if ($request->hasFile('team_logo')) {
            $validated['team_logo_hash'] = hash_file('sha256', $request->file('team_logo')->getRealPath());
        }
        $validated['competition_id'] = $competition->id;
        $canonical = json_encode($validated, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $hash = hash('sha256', $canonical);

        $existing = TeamRegistrationSubmission::where('idempotency_key', $key)->first();
        if ($existing) {
            abort_unless(hash_equals($existing->request_hash, $hash), 409);

            return back()->with('registration_receipt', 'PENGAJUAN-'.str_pad((string) $existing->id, 8, '0', STR_PAD_LEFT));
        }

        $throttleKey = 'registration|'.$competition->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            abort(429, 'Terlalu banyak pengajuan. Coba lagi nanti.');
        }

        abort_unless($competition->isRegistrationOpen(), 404);
        RateLimiter::hit($throttleKey, 60);

        $logoPath = null;
        if ($request->hasFile('team_logo')) {
            $logoPath = $request->file('team_logo')->store('registration-logos', 'local');
            if ($logoPath === false) {
                throw ValidationException::withMessages(['team_logo' => 'Logo gagal disimpan. Silakan coba lagi.']);
            }
        }

        try {
            $submission = DB::transaction(function () use ($competition, $key, $hash, $request, $logoPath): TeamRegistrationSubmission {
                $competition = Competition::query()->lockForUpdate()->findOrFail($competition->id);
                abort_unless($competition->isRegistrationOpen(), 404);

                do {
                    $referenceCode = 'REG-'.strtoupper(Str::random(8));
                } while (TeamRegistrationSubmission::where('reference_code', $referenceCode)->exists());

                $submission = TeamRegistrationSubmission::create([
                    'competition_id' => $competition->id,
                    'idempotency_key' => $key,
                    'reference_code' => $referenceCode,
                    'request_hash' => $hash,
                    'team_name' => $request->validated('team_name'),
                    'logo_path' => $logoPath,
                    'organization_name' => $request->validated('organization_name'),
                    'city' => $request->validated('city'),
                    'contact_name' => $request->validated('contact_name'),
                    'contact_phone' => $request->validated('contact_phone'),
                    'contact_email' => $request->validated('contact_email'),
                    'privacy_notice_version' => $request->validated('privacy_notice_version'),
                    'privacy_accepted_at' => now(),
                    'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);

                foreach ($request->validated('players') as $player) {
                    $submission->players()->create([
                        'full_name' => $player['full_name'],
                        'jersey_number' => $player['jersey_number'],
                        'position' => $player['position'],
                    ]);
                }

                return $submission;
            });
        } catch (Throwable $exception) {
            if ($logoPath !== null) {
                Storage::disk('local')->delete($logoPath);
            }

            throw $exception;
        }

        return back()->with('registration_receipt', 'PENGAJUAN-'.str_pad((string) $submission->id, 8, '0', STR_PAD_LEFT));
    }
}
