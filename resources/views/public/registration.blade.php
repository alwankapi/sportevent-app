@extends('layouts.public')
@section('content')
<div class="mx-auto max-w-3xl">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
        <a class="text-midnight hover:underline transition-colors duration-200" href="{{ route('public.home') }}">Beranda</a> <span class="text-muted">/ Pendaftaran</span>
    </nav>

    <h1 id="content" tabindex="-1" class="display text-5xl text-midnight">Daftarkan tim</h1>
    <p class="mt-3 text-muted">{{ $competition->name }} · Pendaftaran tanpa akun.</p>

    @if (session('registration_receipt'))
        <div role="status" class="mt-6 border-l-4 border-midnight bg-line-subtle p-4">
            <p class="font-semibold">Pengajuan diterima</p>
            <p class="mt-1 text-sm">Nomor penerimaan: <strong>{{ session('registration_receipt') }}</strong></p>
        </div>
    @endif

    @if ($errors->any())
        <div data-form-errors role="alert" tabindex="-1" aria-labelledby="registration-errors-title" class="mt-6 border-l-4 border-danger bg-line-subtle p-4">
            <p id="registration-errors-title" class="font-semibold text-midnight">Periksa kembali isian berikut.</p>
            <ul class="mt-2 list-inside list-disc text-sm text-midnight">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.registrations.store', $competition) }}" enctype="multipart/form-data" class="mt-8 space-y-8">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) Str::uuid() }}">
        <input type="hidden" name="privacy_notice_version" value="privacy-2026-11">

        <fieldset class="space-y-5">
            <legend class="text-xl font-semibold text-midnight">Identitas tim</legend>
            <div>
                <label for="team_logo" class="block text-sm font-medium">Logo tim (opsional)</label>
                <p id="team_logo-help" class="mt-2 text-sm text-muted">JPG, PNG, atau WebP. Maksimal 2 MB dan 4096 × 4096 piksel. Pilih ulang file jika validasi gagal.</p>
                <input type="file" id="team_logo" name="team_logo" accept="image/jpeg,image/png,image/webp" aria-describedby="team_logo-help{{ $errors->has('team_logo') ? ' team_logo-error' : '' }}" @if($errors->has('team_logo')) aria-invalid="true" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 border-line bg-white px-4 py-3">
                @error('team_logo')<p id="team_logo-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="team_name" class="block text-sm font-medium">Nama tim <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                <input id="team_name" name="team_name" value="{{ old('team_name') }}" required maxlength="160" @if($errors->has('team_name')) aria-invalid="true" aria-describedby="team_name-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('team_name')) border-danger @else border-line @endif bg-white px-4 py-3 transition-colors duration-200 focus:border-midnight focus:outline-none focus:ring-2 focus:ring-midnight/20">
                @error('team_name')<p id="team_name-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="organization_name" class="block text-sm font-medium">Organisasi</label>
                    <input id="organization_name" name="organization_name" value="{{ old('organization_name') }}" maxlength="180" @if($errors->has('organization_name')) aria-invalid="true" aria-describedby="organization_name-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('organization_name')) border-danger @else border-line @endif bg-white px-4 py-3">
                    @error('organization_name')<p id="organization_name-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="city" class="block text-sm font-medium">Kota</label>
                    <input id="city" name="city" value="{{ old('city') }}" maxlength="120" @if($errors->has('city')) aria-invalid="true" aria-describedby="city-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('city')) border-danger @else border-line @endif bg-white px-4 py-3">
                    @error('city')<p id="city-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-xl font-semibold">Kontak penanggung jawab</legend>
            <p class="text-sm text-muted">Kontak ini bersifat privat dan hanya ditinjau oleh administrator berwenang.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="contact_name" class="block text-sm font-medium">Nama <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required maxlength="150" @if($errors->has('contact_name')) aria-invalid="true" aria-describedby="contact_name-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('contact_name')) border-danger @else border-line @endif bg-white px-4 py-3">
                    @error('contact_name')<p id="contact_name-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="contact_phone" class="block text-sm font-medium">Telepon/WhatsApp <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                    <input id="contact_phone" name="contact_phone" value="{{ old('contact_phone') }}" required maxlength="30" @if($errors->has('contact_phone')) aria-invalid="true" aria-describedby="contact_phone-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('contact_phone')) border-danger @else border-line @endif bg-white px-4 py-3">
                    @error('contact_phone')<p id="contact_phone-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="contact_email" class="block text-sm font-medium">Email</label>
                <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email') }}" maxlength="191" @if($errors->has('contact_email')) aria-invalid="true" aria-describedby="contact_email-error" @endif class="mt-2 block min-h-12 w-full rounded-xl border-2 @if($errors->has('contact_email')) border-danger @else border-line @endif bg-white px-4 py-3">
                @error('contact_email')<p id="contact_email-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <fieldset class="space-y-5" x-data="{
            players: @js(old('players', [['full_name' => '', 'jersey_number' => '', 'position' => '', 'is_starter' => '1']])),
            errors: @js($errors->getMessages()),
            addPlayer() {
                if (this.players.length < 50) {
                    this.players.push({ full_name: '', jersey_number: '', position: '', is_starter: '1' });
                }
            },
            hasError(field, index) {
                return Boolean(this.errors['players.' + index + '.' + field]);
            },
            errorText(field, index) {
                return this.errors['players.' + index + '.' + field]?.[0] ?? '';
            }
        }">
            <legend class="text-xl font-semibold">Daftar pemain awal</legend>
            <p class="text-sm text-muted">Tambahkan 1–50 pemain. Nomor punggung pada setiap pemain harus berbeda.</p>

            <div class="space-y-4">
                <template x-for="(player, index) in players" :key="index">
                    <div class="grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-[2fr_1fr_2fr_auto]">
                        <div>
                            <label :for="'player_name_' + index" class="block text-sm font-medium">Nama pemain <span x-text="index + 1"></span> <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <input :id="'player_name_' + index" :name="'players[' + index + '][full_name]'" x-model="player.full_name" required maxlength="160" :aria-invalid="hasError('full_name', index)" :aria-describedby="hasError('full_name', index) ? 'player_name_' + index + '-error' : null" :class="hasError('full_name', index) ? 'border-danger' : 'border-line'" class="mt-2 min-h-12 w-full rounded-xl border-2 bg-white px-3 py-3">
                            <p x-show="hasError('full_name', index)" :id="'player_name_' + index + '-error'" x-text="errorText('full_name', index)" class="mt-1 text-sm font-semibold text-danger"></p>
                        </div>
                        <div>
                            <label :for="'jersey_' + index" class="block text-sm font-medium">Nomor <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <input :id="'jersey_' + index" :name="'players[' + index + '][jersey_number]'" x-model="player.jersey_number" required maxlength="10" pattern="[A-Z0-9-]+" title="Gunakan huruf kapital, angka, atau tanda hubung" :aria-invalid="hasError('jersey_number', index)" :aria-describedby="hasError('jersey_number', index) ? 'jersey_' + index + '-error' : null" :class="hasError('jersey_number', index) ? 'border-danger' : 'border-line'" class="mt-2 min-h-12 w-full rounded-xl border-2 bg-white px-3 py-3">
                            <p x-show="hasError('jersey_number', index)" :id="'jersey_' + index + '-error'" x-text="errorText('jersey_number', index)" class="mt-1 text-sm font-semibold text-danger"></p>
                        </div>
                        <div>
                            <label :for="'position_' + index" class="block text-sm font-medium">Posisi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
                            <input :id="'position_' + index" :name="'players[' + index + '][position]'" x-model="player.position" required maxlength="60" :aria-invalid="hasError('position', index)" :aria-describedby="hasError('position', index) ? 'position_' + index + '-error' : null" :class="hasError('position', index) ? 'border-danger' : 'border-line'" class="mt-2 min-h-12 w-full rounded-xl border-2 bg-white px-3 py-3">
                            <p x-show="hasError('position', index)" :id="'position_' + index + '-error'" x-text="errorText('position', index)" class="mt-1 text-sm font-semibold text-danger"></p>
                        </div>
                        <div>
                            <label :for="'starter_' + index" class="block text-sm font-medium">Status pemain</label>
                            <select :id="'starter_' + index" :name="'players[' + index + '][is_starter]'" x-model="player.is_starter" required :aria-invalid="hasError('is_starter', index)" :aria-describedby="hasError('is_starter', index) ? 'starter_' + index + '-error' : null" :class="hasError('is_starter', index) ? 'border-danger' : 'border-line'" class="mt-2 min-h-12 w-full rounded-xl border-2 bg-white px-3 py-3">
                                <option value="1">Inti</option>
                                <option value="0">Cadangan</option>
                            </select>
                            <p x-show="hasError('is_starter', index)" :id="'starter_' + index + '-error'" x-text="errorText('is_starter', index)" class="mt-1 text-sm font-semibold text-danger"></p>
                        </div>
                        <button type="button" x-on:click="players.splice(index, 1)" x-bind:disabled="players.length === 1" class="min-h-12 self-end rounded-full border-2 border-line px-4 py-3 font-semibold text-midnight hover:bg-line-subtle disabled:cursor-not-allowed disabled:opacity-40" :aria-label="'Hapus pemain ' + (index + 1)">Hapus</button>
                    </div>
                </template>
            </div>

            <button type="button" x-on:click="addPlayer()" x-bind:disabled="players.length >= 50" class="min-h-12 rounded-full border-2 border-midnight px-5 py-3 font-semibold text-midnight hover:bg-midnight hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                Tambah pemain
            </button>

            @foreach ($errors->getMessages() as $field => $messages)
                @if (str_starts_with($field, 'players.') || $field === 'players')
                    <p class="text-sm font-semibold text-danger">{{ $messages[0] }}</p>
                    @break
                @endif
            @endforeach
        </fieldset>

        <div>
            <label class="flex min-h-12 items-start gap-3 text-sm">
                <input type="checkbox" name="privacy_accepted" value="1" required @if($errors->has('privacy_accepted')) aria-invalid="true" aria-describedby="privacy_accepted-error" @endif class="mt-1 size-5 accent-midnight">
                <span>Saya menyetujui penggunaan data kontak dan daftar pemain untuk proses pendaftaran serta verifikasi.</span>
            </label>
            @error('privacy_accepted')<p id="privacy_accepted-error" class="mt-2 text-sm font-semibold text-danger">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="min-h-12 w-full rounded-full bg-lime px-6 py-3 font-semibold text-midnight hover:bg-lime-hover focus:ring-4 focus:ring-lime focus:ring-offset-2 sm:w-auto">Kirim pengajuan</button>
    </form>
</div>
@endsection
