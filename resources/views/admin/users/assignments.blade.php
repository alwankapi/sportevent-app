@extends('layouts.admin')
@section('content')
<div class="space-y-6">
  <div>
    <p class="label">Otorisasi Terbatas Event</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight">{{ $title }}</h1>
    <p class="mt-2 text-sm text-muted">Tugaskan akun internal untuk mengelola event tertentu sesuai masa berlaku penugasan.</p>
  </div>

  @if(session('status'))
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success">{{ session('status') }}</p>
  @endif

  <x-form.validation-summary :errors="$errors" />

  @if($canManage)
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="assign-heading">
      <h2 id="assign-heading" class="text-lg font-semibold text-midnight">Tambah atau perbarui penugasan event</h2>
      <form method="POST" action="{{ route('internal.event-assignments.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @csrf
        <label class="block text-sm font-medium text-midnight">
          Event <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <select name="event_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih event</option>
            @foreach($events as $event)
              <option value="{{ $event->id }}" @selected((string) old('event_id', \App\Support\AdminEventContext::activeEventId(auth()->user())) === (string) $event->id)>{{ $event->name }}</option>
            @endforeach
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Pengguna <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <select name="user_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih akun</option>
            @foreach($users as $account)
              <option value="{{ $account->id }}" @selected((string) old('user_id') === (string) $account->id)>{{ $account->name }} ({{ $account->email }})</option>
            @endforeach
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Role event <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <select name="role_id" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            @foreach($eventRoles as $role)
              <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>{{ $role->name }}</option>
            @endforeach
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Berlaku mulai (opsional)
          <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
        </label>

        <label class="block text-sm font-medium text-midnight">
          Berakhir pada (opsional)
          <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
        </label>

        <div class="flex items-end">
          <x-ui.button type="submit" class="w-full sm:w-auto">Simpan penugasan</x-ui.button>
        </div>
      </form>
    </section>
  @endif

  @if($assignments->isEmpty())
    <x-ui.empty-state title="Belum ada penugasan event" text="Penugasan Event Admin yang aktif atau dicabut akan tercatat di sini." />
  @else
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar penugasan event" tabindex="0">
      <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Event</th>
            <th scope="col" class="p-4">Pengguna</th>
            <th scope="col" class="p-4">Role</th>
            <th scope="col" class="p-4">Masa berlaku</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          @foreach($assignments as $assignment)
            <tr>
              <th scope="row" class="p-4 font-semibold text-midnight">{{ $assignment->event?->name }}</th>
              <td class="p-4">{{ $assignment->user?->name }} <span class="block text-xs text-muted">{{ $assignment->user?->email }}</span></td>
              <td class="p-4">{{ $assignment->role?->name }}</td>
              <td class="num p-4 text-xs text-muted">
                {{ $assignment->starts_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Langsung aktif' }}
                –
                {{ $assignment->ends_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Tanpa batas' }}
              </td>
              <td class="p-4">
                @php($isActiveNow = $assignment->isActive())
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-success/10 text-success' => $isActiveNow,
                  'bg-line-subtle text-muted' => ! $isActiveNow,
                ])>
                  {{ $isActiveNow ? 'Aktif' : ($assignment->status === 'revoked' ? 'Dicabut' : 'Tidak aktif/kedaluwarsa') }}
                </span>
              </td>
              <td class="p-4">
                @if($canManage && $assignment->status === 'active')
                  <x-ui.action-menu :id="'assignment-actions-'.$assignment->id" :label="'Aksi penugasan '.$assignment->user?->name">
                    <form method="POST" action="{{ route('internal.event-assignments.revoke', $assignment) }}">
                      @csrf
                      <button type="submit" class="inline-flex min-h-11 items-center gap-3 rounded-full px-4 text-left text-sm font-medium text-danger transition-colors hover:bg-danger/10">
                        <x-ui.icon name="user-x" />
                        <span>Cabut akses</span>
                      </button>
                    </form>
                  </x-ui.action-menu>
                @else
                  <span class="text-xs text-muted">—</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $assignments->links() }}</div>
  @endif
</div>
@endsection
