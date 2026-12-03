@extends('layouts.public')
@section('content')
<div class="mx-auto max-w-3xl">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-text-secondary">
        <a class="text-primary hover:text-accent transition-colors duration-200" href="{{ route('public.home') }}">Beranda</a> <span class="text-border">/ Pendaftaran</span>
    </nav>

    <h1 id="content" tabindex="-1" class="font-heading text-5xl font-bold text-primary">Daftarkan tim</h1>
    <p class="mt-3 text-text-secondary">{{ $competition->name }} · Pendaftaran tanpa akun.</p>

    @if (session('registration_receipt'))
        <div role="status" class="mt-6 border-l-4 border-accent-600 bg-accent-50 p-4">
            <p class="font-semibold">Pengajuan diterima</p>
            <p class="mt-1 text-sm">Nomor penerimaan: <strong>{{ session('registration_receipt') }}</strong></p>
        </div>
    @endif

    @if ($errors->any())
        <div data-form-errors role="alert" tabindex="-1" aria-labelledby="registration-errors-title" class="mt-6 border-l-4 border-danger-600 bg-accent-50 p-4">
            <p id="registration-errors-title" class="font-semibold text-accent-700">Periksa kembali isian berikut.</p>
            <ul class="mt-2 list-inside list-disc text-sm text-accent-700">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('public.registrations.store', $competition) }}" enctype="multipart/form-data" class="mt-8 space-y-8">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) Str::uuid() }}">
        <input type="hidden" name="privacy_notice_version" value="privacy-2026-11">

        <fieldset class="space-y-5">
            <legend class="font-heading text-2xl font-bold text-primary">Identitas tim</legend>
            <div>
                <label for="team_logo" class="block text-sm font-medium">Logo tim (opsional)</label>
                <p id="team_logo-help" class="mt-2 text-sm text-text-secondary">JPG, PNG, atau WebP. Maksimal 2 MB dan 4096 × 4096 piksel. Pilih ulang file jika validasi gagal.</p>
                <input type="file" id="team_logo" name="team_logo" accept="image/jpeg,image/png,image/webp" aria-describedby="team_logo-help{{ $errors->has('team_logo') ? ' team_logo-error' : '' }}" @if($errors->has('team_logo')) aria-invalid="true" @endif class="mt-2 block min-h-12 w-full border-2 border-border bg-surface px-4 py-3">
                @error('team_logo')<p id="team_logo-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="team_name" class="block text-sm font-medium">Nama tim (wajib)</label>
                <input id="team_name" name="team_name" value="{{ old('team_name') }}" required maxlength="160" @if($errors->has('team_name')) aria-invalid="true" aria-describedby="team_name-error" @endif class="mt-2 block min-h-12 w-full rounded-lg border-2 @if($errors->has('team_name')) border-danger-600 @else border-border @endif bg-surface px-4 py-3 transition-colors duration-200 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                @error('team_name')<p id="team_name-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="organization_name" class="block text-sm font-medium">Organisasi</label>
                    <input id="organization_name" name="organization_name" value="{{ old('organization_name') }}" maxlength="180" @if($errors->has('organization_name')) aria-invalid="true" aria-describedby="organization_name-error" @endif class="mt-2 block min-h-12 w-full border-2 @if($errors->has('organization_name')) border-danger-600 @else border-text-secondary @endif bg-surface px-4 py-3">
                    @error('organization_name')<p id="organization_name-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="city" class="block text-sm font-medium">Kota</label>
                    <input id="city" name="city" value="{{ old('city') }}" maxlength="120" @if($errors->has('city')) aria-invalid="true" aria-describedby="city-error" @endif class="mt-2 block min-h-12 w-full border-2 @if($errors->has('city')) border-danger-600 @else border-text-secondary @endif bg-surface px-4 py-3">
                    @error('city')<p id="city-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="text-xl font-semibold">Kontak penanggung jawab</legend>
            <p class="text-sm text-text-secondary">Kontak ini bersifat privat dan hanya ditinjau oleh administrator berwenang.</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="contact_name" class="block text-sm font-medium">Nama (wajib)</label>
                    <input id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required maxlength="150" @if($errors->has('contact_name')) aria-invalid="true" aria-describedby="contact_name-error" @endif class="mt-2 block min-h-12 w-full border-2 @if($errors->has('contact_name')) border-danger-600 @else border-text-secondary @endif bg-surface px-4 py-3">
                    @error('contact_name')<p id="contact_name-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="contact_phone" class="block text-sm font-medium">Telepon/WhatsApp (wajib)</label>
                    <input id="contact_phone" name="contact_phone" value="{{ old('contact_phone') }}" required maxlength="30" @if($errors->has('contact_phone')) aria-invalid="true" aria-describedby="contact_phone-error" @endif class="mt-2 block min-h-12 w-full border-2 @if($errors->has('contact_phone')) border-danger-600 @else border-text-secondary @endif bg-surface px-4 py-3">
                    @error('contact_phone')<p id="contact_phone-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="contact_email" class="block text-sm font-medium">Email</label>
                <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email') }}" maxlength="191" @if($errors->has('contact_email')) aria-invalid="true" aria-describedby="contact_email-error" @endif class="mt-2 block min-h-12 w-full border-2 @if($errors->has('contact_email')) border-danger-600 @else border-text-secondary @endif bg-surface px-4 py-3">
                @error('contact_email')<p id="contact_email-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <fieldset class="space-y-5" x-data="{
            players: @js(old('players', [['full_name' => '', 'jersey_number' => '', 'position' => '']])),
            errors: @js($errors->getMessages()),
            addPlayer() {
                if (this.players.length < 50) {
                    this.players.push({ full_name: '', jersey_number: '', position: '' });
                }
            },
            hasError(field, index) {
                return Boolean(this.errors['players.' + index + '.' + field]);
            },
            errorText(field, index) {
                return this.errors['players.' + index + '.' + field]?.[0] ?? '';
            }
        }">
            <legend class="text-xl font-semibold">Roster awal</legend>
            <p class="text-sm text-text-secondary">Tambahkan 1–50 pemain. Nomor punggung pada setiap pemain harus berbeda.</p>

            <div class="space-y-4">
                <template x-for="(player, index) in players" :key="index">
                    <div class="grid gap-3 border border-border p-4 sm:grid-cols-[2fr_1fr_2fr_auto]">
                        <div>
                            <label :for="'player_name_' + index" class="block text-sm font-medium">Nama pemain <span x-text="index + 1"></span> (wajib)</label>
                            <input :id="'player_name_' + index" :name="'players[' + index + '][full_name]'" x-model="player.full_name" required maxlength="160" :aria-invalid="hasError('full_name', index)" :aria-describedby="hasError('full_name', index) ? 'player_name_' + index + '-error' : null" :class="hasError('full_name', index) ? 'border-danger-600' : 'border-text-secondary'" class="mt-2 min-h-12 w-full border-2 bg-surface px-3 py-3">
                            <p x-show="hasError('full_name', index)" :id="'player_name_' + index + '-error'" x-text="errorText('full_name', index)" class="mt-1 text-sm font-semibold text-danger-600"></p>
                        </div>
                        <div>
                            <label :for="'jersey_' + index" class="block text-sm font-medium">Nomor (wajib)</label>
                            <input :id="'jersey_' + index" :name="'players[' + index + '][jersey_number]'" x-model="player.jersey_number" required maxlength="10" pattern="[A-Z0-9-]+" title="Gunakan huruf kapital, angka, atau tanda hubung" :aria-invalid="hasError('jersey_number', index)" :aria-describedby="hasError('jersey_number', index) ? 'jersey_' + index + '-error' : null" :class="hasError('jersey_number', index) ? 'border-danger-600' : 'border-text-secondary'" class="mt-2 min-h-12 w-full border-2 bg-surface px-3 py-3">
                            <p x-show="hasError('jersey_number', index)" :id="'jersey_' + index + '-error'" x-text="errorText('jersey_number', index)" class="mt-1 text-sm font-semibold text-danger-600"></p>
                        </div>
                        <div>
                            <label :for="'position_' + index" class="block text-sm font-medium">Posisi (wajib)</label>
                            <input :id="'position_' + index" :name="'players[' + index + '][position]'" x-model="player.position" required maxlength="60" :aria-invalid="hasError('position', index)" :aria-describedby="hasError('position', index) ? 'position_' + index + '-error' : null" :class="hasError('position', index) ? 'border-danger-600' : 'border-text-secondary'" class="mt-2 min-h-12 w-full border-2 bg-surface px-3 py-3">
                            <p x-show="hasError('position', index)" :id="'position_' + index + '-error'" x-text="errorText('position', index)" class="mt-1 text-sm font-semibold text-danger-600"></p>
                        </div>
                        <button type="button" x-on:click="players.splice(index, 1)" x-bind:disabled="players.length === 1" class="min-h-12 self-end border-2 border-border px-4 py-3 font-semibold text-accent-700 hover:bg-accent-50 disabled:cursor-not-allowed disabled:opacity-40" :aria-label="'Hapus pemain ' + (index + 1)">Hapus</button>
                    </div>
                </template>
            </div>

            <button type="button" x-on:click="addPlayer()" x-bind:disabled="players.length >= 50" class="min-h-12 border-2 border-primary px-5 py-3 font-semibold text-primary hover:bg-primary hover:text-white disabled:cursor-not-allowed disabled:opacity-40">
                Tambah pemain
            </button>

            @foreach ($errors->getMessages() as $field => $messages)
                @if (str_starts_with($field, 'players.') || $field === 'players')
                    <p class="text-sm font-semibold text-danger-600">{{ $messages[0] }}</p>
                    @break
                @endif
            @endforeach
        </fieldset>

        <div>
            <label class="flex min-h-12 items-start gap-3 text-sm">
                <input type="checkbox" name="privacy_accepted" value="1" required @if($errors->has('privacy_accepted')) aria-invalid="true" aria-describedby="privacy_accepted-error" @endif class="mt-1 size-5">
                <span>Saya menyetujui penggunaan data kontak dan roster untuk proses pendaftaran serta verifikasi.</span>
            </label>
            @error('privacy_accepted')<p id="privacy_accepted-error" class="mt-2 text-sm font-semibold text-danger-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="min-h-12 w-full bg-accent-600 px-6 py-3 font-semibold text-white hover:bg-accent-700 focus:ring-4 focus:ring-accent-600 focus:ring-offset-2 sm:w-auto">Kirim pengajuan</button>
    </form>
</div>
@endsection
