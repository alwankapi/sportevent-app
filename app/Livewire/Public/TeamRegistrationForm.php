<?php

namespace App\Livewire\Public;

use App\Models\Competition;
use App\Models\TeamRegistrationSubmission;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Form pendaftaran tim publik (tanpa akun).
 * Hanya menulis pengajuan baru berstatus pending ke team_registration_submissions dan submission_players.
 * Tidak menyentuh master teams/players, roster resmi, jadwal, atau DSP.
 */
#[Layout('components.layouts.public')]
class TeamRegistrationForm extends Component
{
    use WithFileUploads;

    public Competition $competition;

    public mixed $team_logo = null;

    public string $team_name = '';

    public string $organization_name = '';

    public string $city = '';

    public string $contact_name = '';

    public string $contact_phone = '';

    public string $contact_email = '';

    /** @var array<int, array{full_name: string, jersey_number: string|int, position: string}> */
    public array $players = [];

    public bool $consent = false;

    public string $website = '';

    public string $idempotency_key = '';

    public bool $submitted = false;

    public ?string $reference = null;

    public int $retryAfter = 0;

    public function mount(Competition $competition): void
    {
        $competition->loadMissing(['event', 'sport']);
        abort_if($competition->status === 'archived' || $competition->event->status === 'archived', 404);
        $this->competition = $competition;
        $this->idempotency_key = (string) old('idempotency_key', Str::uuid());
        $this->team_name = (string) old('team_name', '');
        $this->organization_name = (string) old('organization_name', '');
        $this->city = (string) old('city', '');
        $this->contact_name = (string) old('contact_name', '');
        $this->contact_phone = (string) old('contact_phone', '');
        $this->contact_email = (string) old('contact_email', '');

        $oldPlayers = old('players');
        if (is_array($oldPlayers) && count($oldPlayers) > 0) {
            $this->players = collect($oldPlayers)->values()->map(fn (mixed $player): array => [
                'full_name' => (string) ($player['full_name'] ?? ''),
                'jersey_number' => (string) ($player['jersey_number'] ?? ''),
                'position' => (string) ($player['position'] ?? ''),
                'is_starter' => $player['is_starter'] ?? true,
                'nik' => (string) ($player['nik'] ?? ''),
                'photo' => null,
                'ktp' => null,
                'key' => (string) Str::uuid(),
            ])->all();
        } else {
            $this->players = [$this->blankPlayer()];
        }

        if (session('registration_receipt')) {
            $this->submitted = true;
            $this->reference = (string) session('registration_receipt');
        }
    }

    /**
     * @return array{full_name: string, jersey_number: string, position: string}
     */
    private function blankPlayer(): array
    {
        return ['full_name' => '', 'jersey_number' => '', 'position' => '', 'is_starter' => true, 'nik' => '', 'photo' => null, 'ktp' => null, 'key' => (string) Str::uuid()];
    }

    public function isOpen(): bool
    {
        return $this->competition->isRegistrationOpen();
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function limits(): array
    {
        $settings = $this->competition->settings ?? [];

        return [
            (int) ($settings['roster_min'] ?? config('registration.roster_min', 1)),
            (int) ($settings['roster_max'] ?? config('registration.roster_max', 30)),
        ];
    }

    /**
     * @return list<string>
     */
    public function positions(): array
    {
        $code = $this->competition->sport->code ?? 'default';

        return config("registration.positions.{$code}", config('registration.positions.default'));
    }

    public function addPlayer(): void
    {
        if (count($this->players) < $this->limits()[1]) {
            $this->players[] = $this->blankPlayer();
        }
    }

    public function removePlayer(int $index): void
    {
        if (count($this->players) > 1 && array_key_exists($index, $this->players)) {
            unset($this->players[$index]);
            $this->players = array_values($this->players);
            $this->resetErrorBag('players');
        }
    }

    public function removeLogo(): void
    {
        $this->reset('team_logo');
        $this->resetErrorBag('team_logo');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        [$min, $max] = $this->limits();

        return [
            'team_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'team_name' => ['required', 'string', 'min:3', 'max:160'],
            'organization_name' => ['nullable', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['required', 'string', 'min:3', 'max:150'],
            'contact_phone' => ['required', 'regex:/^(\+62|62|0)8[1-9][0-9]{6,11}$/'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'players' => ['required', 'array', "min:{$min}", "max:{$max}"],
            'players.*.nik' => ['required', 'string', 'regex:/^[0-9]{16}$/', 'distinct'],
            'players.*.photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'players.*.ktp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'players.*.full_name' => ['required', 'string', 'min:2', 'max:160'],
            'players.*.jersey_number' => ['required', 'integer', 'between:0,99', 'distinct'],
            'players.*.position' => ['required', Rule::in($this->positions())],
            'players.*.is_starter' => ['sometimes', 'boolean'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        $attributes = [
            'team_logo' => 'logo tim',
            'team_name' => 'nama tim',
            'organization_name' => 'organisasi / klub',
            'city' => 'kota',
            'contact_name' => 'nama penanggung jawab',
            'contact_phone' => 'nomor kontak',
            'contact_email' => 'email kontak',
            'players' => 'daftar pemain',
            'consent' => 'persetujuan privasi',
        ];

        foreach (array_keys($this->players) as $i) {
            $n = $i + 1;
            $attributes["players.{$i}.full_name"] = "nama pemain {$n}";
            $attributes["players.{$i}.jersey_number"] = "nomor punggung pemain {$n}";
            $attributes["players.{$i}.position"] = "posisi pemain {$n}";
            $attributes["players.{$i}.is_starter"] = "status pemain {$n}";
            $attributes["players.{$i}.nik"] = "NIK pemain {$n}";
            $attributes["players.{$i}.photo"] = "pas foto pemain {$n}";
            $attributes["players.{$i}.ktp"] = "foto KTP pemain {$n}";
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'required' => 'Isi :attribute.',
            'players.*.nik.regex' => 'NIK harus terdiri dari 16 digit angka.',
            'players.*.nik.distinct' => 'NIK tidak boleh sama dengan pemain lain.',
            'image' => ':attribute harus berupa gambar yang valid.',
            'mimes' => 'Format :attribute harus JPG, PNG, atau WebP.',
            'players.*.photo.max' => 'Ukuran pas foto maksimal 2 MB.',
            'players.*.ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
            'dimensions' => 'Dimensi :attribute maksimal 4096 × 4096 piksel.',
            'team_logo.image' => 'Logo tim harus berupa file gambar yang valid.',
            'team_logo.mimes' => 'Format logo tim harus JPG, PNG, atau WebP.',
            'team_logo.max' => 'Ukuran logo tim maksimal 2 MB.',
            'team_logo.dimensions' => 'Dimensi logo tim maksimal 4096 × 4096 piksel.',
            'contact_phone.regex' => 'Nomor kontak harus nomor seluler Indonesia, contoh 081234567890.',
            'contact_email.email' => 'Format email kontak tidak valid.',
            'players.*.jersey_number.distinct' => 'Nomor punggung tidak boleh sama dengan pemain lain.',
            'players.*.jersey_number.between' => 'Nomor punggung harus antara 0 dan 99.',
            'players.*.position.in' => 'Pilih posisi dari daftar.',
            'players.*.is_starter.boolean' => 'Pilih status pemain Inti atau Cadangan.',
            'players.min' => 'Daftar pemain minimal :min pemain.',
            'players.max' => 'Daftar pemain maksimal :max pemain.',
            'consent.accepted' => 'Setujui pemberitahuan privasi untuk melanjutkan.',
        ];
    }

    public function submit(): void
    {
        $this->retryAfter = 0;
        $this->resetErrorBag('form');

        if (! $this->isOpen()) {
            $this->addError('form', 'Pendaftaran kompetisi ini sedang tidak dibuka.');

            return;
        }

        // Honeypot: bot mengisi field tersembunyi. Tampilkan sukses palsu, jangan simpan apa pun.
        if ($this->website !== '') {
            $this->submitted = true;
            $this->reference = 'REG-'.strtoupper(Str::random(8));

            return;
        }

        // Retry atau klik ganda dengan kunci idempotensi sama: kembalikan pengajuan yang sudah ada tanpa menghitung batas laju.
        if ($existing = $this->findExisting()) {
            $this->finish($existing);

            return;
        }

        $ipKey = 'reg-ip:'.$this->competition->id.':'.request()->ip();
        $ipConfig = config('registration.limit_ip');
        if (RateLimiter::tooManyAttempts($ipKey, $ipConfig['attempts'])) {
            $this->tooMany(RateLimiter::availableIn($ipKey));

            return;
        }

        $this->contact_phone = (string) preg_replace('/[\s\-().]/', '', $this->contact_phone);
        $this->validate();

        $phoneKey = 'reg-phone:'.$this->competition->id.':'.sha1($this->normalizedPhone());
        $phoneConfig = config('registration.limit_phone');
        if (RateLimiter::tooManyAttempts($phoneKey, $phoneConfig['attempts'])) {
            $this->tooMany(RateLimiter::availableIn($phoneKey));

            return;
        }

        RateLimiter::hit($ipKey, $ipConfig['seconds']);
        RateLimiter::hit($phoneKey, $phoneConfig['seconds']);

        try {
            $submission = $this->persist();
        } catch (UniqueConstraintViolationException) {
            $submission = $this->findExisting();
        } catch (Throwable $exception) {
            report($exception);
            $this->addError('form', 'Pengajuan belum dapat disimpan. Data Anda masih tersedia, silakan coba kirim lagi.');

            return;
        }

        if (! $submission) {
            $this->addError('form', 'Pengajuan belum dapat disimpan. Data Anda masih tersedia, silakan coba kirim lagi.');

            return;
        }

        $this->finish($submission);
    }

    private function tooMany(int $seconds): void
    {
        $this->retryAfter = $seconds;
        $this->addError('form', 'Terlalu banyak percobaan pengiriman. Coba lagi dalam '.ceil($seconds / 60).' menit.');
    }

    private function normalizedPhone(): string
    {
        $digits = (string) preg_replace('/\D/', '', $this->contact_phone);

        return '+'.(str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits);
    }

    private function findExisting(): ?TeamRegistrationSubmission
    {
        return TeamRegistrationSubmission::query()
            ->where('competition_id', $this->competition->id)
            ->where('idempotency_key', $this->idempotency_key)
            ->first();
    }

    private function persist(): TeamRegistrationSubmission
    {
        $logoPath = null;
        if ($this->team_logo !== null) {
            $logoPath = $this->team_logo->store('registration-logos', 'local');
            if ($logoPath === false) {
                throw new \RuntimeException('Logo tim gagal disimpan.');
            }
        }

        $canonicalPayload = [
            'competition_id' => $this->competition->id,
            'team_name' => trim($this->team_name),
            'organization_name' => trim($this->organization_name) ?: null,
            'city' => trim($this->city) ?: null,
            'contact_name' => trim($this->contact_name),
            'contact_phone' => $this->normalizedPhone(),
            'contact_email' => trim($this->contact_email) ?: null,
            'players' => collect($this->players)->map(fn (array $player): array => [
                'full_name' => trim((string) $player['full_name']),
                'jersey_number' => (string) (int) $player['jersey_number'],
                'position' => (string) $player['position'],
                'is_starter' => (bool) ($player['is_starter'] ?? true),
                'nik' => $player['nik'],
                'photo_hash' => hash_file('sha256', $player['photo']->getRealPath()),
                'ktp_hash' => hash_file('sha256', $player['ktp']->getRealPath()),
            ])->values()->all(),
        ];
        if ($logoPath !== null) {
            $canonicalPayload['team_logo_hash'] = hash_file('sha256', Storage::disk('local')->path($logoPath));
        }
        $requestHash = hash('sha256', json_encode($canonicalPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        $storedPaths = [];
        try {
            return DB::transaction(function () use ($logoPath, $requestHash, &$storedPaths): TeamRegistrationSubmission {
                $competition = Competition::query()->lockForUpdate()->findOrFail($this->competition->id);
                abort_unless($competition->isRegistrationOpen(), 404);

                do {
                    $code = 'REG-'.strtoupper(Str::random(8));
                } while (TeamRegistrationSubmission::where('reference_code', $code)->exists());

                $submission = TeamRegistrationSubmission::create([
                    'competition_id' => $competition->id,
                    'idempotency_key' => $this->idempotency_key,
                    'reference_code' => $code,
                    'request_hash' => $requestHash,
                    'team_name' => trim($this->team_name),
                    'logo_path' => $logoPath,
                    'organization_name' => trim($this->organization_name) ?: null,
                    'city' => trim($this->city) ?: null,
                    'contact_name' => trim($this->contact_name),
                    'contact_phone' => $this->normalizedPhone(),
                    'contact_email' => trim($this->contact_email) ?: null,
                    'privacy_notice_version' => config('registration.privacy_policy_version'),
                    'privacy_accepted_at' => now(),
                    'ip_hash' => hash_hmac('sha256', (string) request()->ip(), (string) config('app.key')),
                    'status' => 'pending',
                    'submitted_at' => now(),
                ]);

                foreach ($this->players as $player) {
                    $paths = [];
                    foreach (['photo', 'ktp'] as $field) {
                        $path = $player[$field]->store('registration-players', 'local');
                        if ($path === false) {
                            throw new \RuntimeException('Dokumen pemain gagal disimpan.');
                        }
                        $storedPaths[] = $path;
                        $paths[$field.'_path'] = $path;
                    }
                    $submission->players()->create([
                        'full_name' => trim((string) $player['full_name']),
                        'jersey_number' => (string) (int) $player['jersey_number'],
                        'position' => (string) $player['position'],
                        'is_starter' => (bool) ($player['is_starter'] ?? true),
                        'nik' => $player['nik'],
                        ...$paths,
                    ]);
                }

                return $submission;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            if ($logoPath !== null) {
                Storage::disk('local')->delete($logoPath);
            }

            throw $exception;
        }
    }

    private function finish(TeamRegistrationSubmission $submission): void
    {
        $this->reference = $submission->reference_code
            ?: 'PENGAJUAN-'.str_pad((string) $submission->id, 8, '0', STR_PAD_LEFT);
        $this->submitted = true;
        // Hapus data pribadi dan file upload sementara dari state Livewire setelah tersimpan.
        $this->reset(['team_logo', 'contact_name', 'contact_phone', 'contact_email', 'players']);
    }

    public function render(): View
    {
        return view('livewire.public.team-registration-form')
            ->title('Daftarkan Tim · '.$this->competition->name);
    }
}
