@extends('layouts.admin')
@section('content')
<div class="mx-auto max-w-2xl space-y-6">
  <x-ui.icon-button icon="arrow-left" label="Kembali ke daftar akun" :href="route('internal.users.index')" wire:navigate />

  <div>
    <p class="label">Manajemen Akun Internal</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
  </div>

  <x-form.validation-summary :errors="$errors" />

  @php($isEdit = $managedUser->exists)
  <form
    method="POST"
    action="{{ $isEdit ? route('internal.users.update', $managedUser) : route('internal.users.store') }}"
    class="space-y-5 rounded-card border border-line bg-white p-6"
  >
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div>
      <label for="name" class="block text-sm font-semibold text-midnight">Nama lengkap <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
      <input id="name" name="name" type="text" value="{{ old('name', $managedUser->name) }}" required maxlength="150" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
      @error('name')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
      <label for="email" class="block text-sm font-semibold text-midnight">Email <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span></label>
      <input id="email" name="email" type="email" value="{{ old('email', $managedUser->email) }}" required maxlength="191" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
      @error('email')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div>
      <label for="phone" class="block text-sm font-semibold text-midnight">Nomor telepon (opsional)</label>
      <input id="phone" name="phone" type="text" value="{{ old('phone', $managedUser->phone) }}" maxlength="30" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
      @error('phone')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="status" class="block text-sm font-semibold text-midnight">Status akun</label>
        <select id="status" name="status" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
          <option value="active" @selected(old('status', $managedUser->status ?? 'active') === 'active')>Aktif</option>
          <option value="inactive" @selected(old('status', $managedUser->status ?? 'active') === 'inactive')>Nonaktif</option>
        </select>
        @error('status')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      @if($canAssignRole)
        @php($currentRoleId = old('role_id', $managedUser->roles->first()?->id))
        <div>
          <label for="role_id" class="block text-sm font-semibold text-midnight">Role platform (opsional)</label>
          <select id="role_id" name="role_id" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Tanpa role platform (khusus Event/Match)</option>
            @foreach($platformRoles as $role)
              <option value="{{ $role->id }}" @selected((string) $currentRoleId === (string) $role->id)>{{ $role->name }}</option>
            @endforeach
          </select>
          @error('role_id')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
        </div>
      @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="password" class="block text-sm font-semibold text-midnight">
          {{ $isEdit ? 'Password baru (kosongkan jika tetap)' : 'Password (min. 12 karakter)' }}@if(!$isEdit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif
        </label>
        <div class="relative mt-2">
          <input id="password" name="password" type="password" @if(!$isEdit) required @endif minlength="12" maxlength="72" autocomplete="new-password" class="min-h-12 w-full rounded-xl border border-line bg-white pl-4 pr-12">
          <x-form.password-toggle target="password" />
        </div>
        @error('password')<p class="mt-1 text-xs font-semibold text-danger">{{ $message }}</p>@enderror
      </div>

      <div>
        <label for="password_confirmation" class="block text-sm font-semibold text-midnight">Konfirmasi password @if(!$isEdit) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif</label>
        <div class="relative mt-2">
          <input id="password_confirmation" name="password_confirmation" type="password" @if(!$isEdit) required @endif minlength="12" maxlength="72" autocomplete="new-password" class="min-h-12 w-full rounded-xl border border-line bg-white pl-4 pr-12">
          <x-form.password-toggle target="password_confirmation" label="konfirmasi password" />
        </div>
      </div>
    </div>

    <div class="flex flex-wrap gap-3 pt-2">
      <x-ui.button type="submit">Simpan akun</x-ui.button>
      <x-ui.button variant="secondary" href="{{ route('internal.users.index') }}" wire:navigate>Batal</x-ui.button>
    </div>
  </form>
</div>
@endsection
