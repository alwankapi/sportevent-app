@extends('layouts.admin')
@section('content')
<div class="space-y-4 sm:space-y-6" x-data="{ filtersOpen: @js($errors->any()) }">
  <div>
    <p class="label">Verifikasi peserta</p>
    <h1 class="display mt-1 text-4xl sm:text-5xl">{{ $title }}</h1>
  </div>

  <nav aria-label="Ringkasan pengajuan menurut status" class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach(['' => 'Total pengajuan'] + $statuses as $status => $label)
      @php($active = ($filters['status'] ?? '') === $status)
      <x-ui.stat-card :label="$status === 'pending' ? 'Menunggu' : $label"
        :value="$status === '' ? $counts->sum() : $counts->get($status, 0)"
        :highlight="$active" :aria-current="$active ? 'page' : null"
        :href="route('internal.registration-submissions.index', array_merge(Arr::only($filters, ['q', 'competition_id']), ['status' => $status ?: null]))" wire:navigate />
    @endforeach
  </nav>

  <x-form.validation-summary />
  <div x-cloak class="flex items-center gap-2 sm:hidden">
    <x-ui.button variant="secondary" class="grow" aria-controls="registration-filters" x-bind:aria-expanded="filtersOpen"
                 @click="filtersOpen = !filtersOpen" x-text="filtersOpen ? 'Tutup filter' : 'Cari dan filter'">Cari dan filter</x-ui.button>
    @if(request()->anyFilled(['q', 'competition_id', 'status']))
      <x-ui.button variant="secondary" :href="route('internal.registration-submissions.index')" wire:navigate>Atur ulang</x-ui.button>
    @endif
  </div>
  <form id="registration-filters" method="GET" action="{{ route('internal.registration-submissions.index') }}" role="search"
        :class="{ 'max-sm:hidden': !filtersOpen }"
        class="grid items-end gap-3 rounded-card border border-line bg-white p-4 sm:grid-cols-2 xl:grid-cols-[1fr_1fr_12rem_auto]"
        x-data="{ loading: false }" @submit="loading = true" @pageshow.window="loading = false">
    <x-form.field id="field-q" name="q" label="Nama tim" class="min-w-0">
      <x-form.input id="field-q" name="q" type="search" placeholder="Cari nama tim" maxlength="160" :value="$filters['q'] ?? ''" />
    </x-form.field>
    <x-form.field id="field-competition_id" name="competition_id" label="Kompetisi" class="min-w-0">
      <select id="field-competition_id" name="competition_id" class="min-h-12 w-full rounded-xl border border-line bg-white px-3 text-sm">
        <option value="">Semua kompetisi</option>
        @foreach($competitions as $competition)
          <option value="{{ $competition->id }}" @selected(($filters['competition_id'] ?? null) == $competition->id)>{{ $competition->name }} · {{ $competition->event->name }}</option>
        @endforeach
      </select>
    </x-form.field>
    <x-form.field id="field-status" name="status" label="Status" class="min-w-0">
      <select id="field-status" name="status" class="min-h-12 w-full rounded-xl border border-line bg-white px-3 text-sm">
        <option value="">Semua status</option>
        @foreach($statuses as $status => $label)
          <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
        @endforeach
      </select>
    </x-form.field>
    <div class="flex min-h-12 items-center gap-2">
      <x-ui.button type="submit" class="flex-1" x-text="loading ? 'Memuat…' : 'Terapkan'">Terapkan</x-ui.button>
      <x-ui.button variant="secondary" class="max-sm:hidden" :href="route('internal.registration-submissions.index')" wire:navigate>Atur ulang</x-ui.button>
    </div>
  </form>

  @if($submissions->isEmpty())
    @if($competitions->isEmpty())
      <x-ui.empty-state title="Belum ada pengajuan pendaftaran" text="Pengajuan tim baru dari halaman pendaftaran publik akan muncul di sini." />
    @else
      <x-ui.empty-state title="Tidak ada pengajuan yang cocok" text="Coba kata kunci lain atau atur ulang filter." />
    @endif
  @else
    <div class="md:rounded-card md:border md:border-line md:bg-white">
      <table role="table" class="w-full text-left text-sm max-md:block">
        <caption class="num pb-3 text-left text-sm text-muted max-md:block md:border-b md:border-line-subtle md:px-5 md:py-3">
          {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari {{ $submissions->total() }} pengajuan
        </caption>
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted max-md:sr-only">
          <tr>
            <th scope="col" class="p-4">Tim</th>
            <th scope="col" class="p-4">Kompetisi / Event</th>
            <th scope="col" class="p-3">Pemain</th>
            <th scope="col" class="p-3">Status</th>
            <th scope="col" class="p-4 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody role="rowgroup" class="max-md:grid max-md:gap-3 md:divide-y md:divide-line-subtle">
          @foreach($submissions as $submission)
            @php($event = $submission->competition->event)
            <tr role="row" class="max-md:grid max-md:grid-cols-[1fr_auto] max-md:items-center max-md:gap-3 max-md:rounded-card max-md:border max-md:border-line max-md:bg-white max-md:p-4">
              <th role="rowheader" scope="row" class="col-span-2 font-semibold md:p-4">
                <div class="flex items-center gap-3">
                  <x-match.team-logo :size="40" :centered="false" aria-hidden="true"
                    :team="['name' => $submission->team_name, 'logo' => $submission->logo_path ? route('internal.registration-submissions.logo', $submission) : null]" />
                  <div class="wrap-anywhere">
                    {{ $submission->team_name }}
                    <p class="num mt-1 text-xs font-normal text-muted"><span class="sr-only">Diajukan </span>{{ $submission->submitted_at?->timezone($event->timezone ?: 'Asia/Jakarta')->format('d/m/Y H:i T') }}</p>
                  </div>
                </div>
              </th>
              <td role="cell" class="wrap-anywhere md:p-4">
                {{ $submission->competition->name }}
                <span class="mt-1 block text-xs text-muted">{{ $event->name }}</span>
              </td>
              <td role="cell" class="num whitespace-nowrap text-muted md:p-3">{{ $submission->players_count }} pemain</td>
              <td role="cell" class="md:p-3">
                <span @class([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $submission->status === 'pending',
                  'bg-success/10 text-success' => $submission->status === 'approved',
                  'bg-danger/10 text-danger' => $submission->status === 'rejected',
                ])>
                  {{ $statuses[$submission->status] ?? $submission->status }}
                </span>
              </td>
              <td role="cell" class="text-right md:p-4">
                <x-ui.button variant="secondary" :href="route('internal.registration-submissions.show', [$submission] + $filters)" wire:navigate :aria-label="'Detail '.$submission->team_name">
                  <x-ui.icon name="eye" /> Detail
                </x-ui.button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div>{{ $submissions->links('admin.pagination') }}</div>
  @endif
</div>
@endsection
