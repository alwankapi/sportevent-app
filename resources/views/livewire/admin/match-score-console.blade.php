<div class="space-y-6">
  @if($statusMessage)
    <div role="status" class="rounded-card border border-success/30 bg-success/10 px-5 py-4 text-sm font-semibold text-success">
      {{ $statusMessage }}
    </div>
  @endif

  @if($errors->any())
    <div data-form-errors role="alert" tabindex="-1" class="rounded-card border border-danger/30 bg-danger/10 p-5">
      <p class="text-sm font-bold text-danger">Periksa kembali input Anda:</p>
      <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-danger">
        @foreach($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Scoreboard utama --}}
  <section class="on-dark rounded-[28px] bg-midnight p-6 text-white sm:p-8" aria-labelledby="scoreboard-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <x-match.status-badge :status="$match->status" />
        <span class="text-xs text-on-dark-muted">
          {{ $match->competition->sport->name }}
          @if($match->match_number) · #{{ $match->match_number }} @endif
        </span>
      </div>
      <span class="num text-xs text-on-dark-muted">
        {{ $match->starts_at?->timezone($match->competition->event->timezone ?: 'Asia/Jakarta')->format('d/m/Y H:i').' WIB' ?: 'Waktu belum ditetapkan' }}
        · {{ $match->venue?->venue?->name ?: 'Venue belum ditetapkan' }}
      </span>
    </div>

    <div class="mt-6 grid grid-cols-[1fr_auto_1fr] items-center gap-4 text-center">
      <div class="space-y-3">
        <h2 id="scoreboard-heading" class="text-lg font-semibold text-white sm:text-xl">
          {{ $match->homeTeam?->team?->name ?? 'TBA' }}
        </h2>
        @if(!$match->is_result_confirmed && !$isVolleyball)
          <div class="flex items-center justify-center gap-2">
            <button
              type="button"
              wire:click="adjustScore('home', -1)"
              wire:loading.attr="disabled"
              class="btn-tactile min-h-11 min-w-11 rounded-full border border-white/25 px-4 text-sm font-bold text-white hover:border-lime"
              aria-label="Kurangi skor home"
            >−1</button>
            <button
              type="button"
              wire:click="adjustScore('home', 1)"
              wire:loading.attr="disabled"
              class="btn-tactile min-h-11 min-w-11 rounded-full bg-lime px-4 text-sm font-bold text-midnight hover:bg-lime-hover"
              aria-label="Tambah skor home"
            >+1</button>
          </div>
        @endif
      </div>

      <div>
        <p
          x-data="{ pop: false }"
          x-init="new MutationObserver(() => { pop = false; $nextTick(() => pop = true); }).observe($el, { characterData: true, childList: true, subtree: true })"
          :class="pop ? 'motion-score-pop' : ''"
          @animationend="pop = false"
          class="display num text-6xl text-white sm:text-7xl"
        >
          {{ $match->home_score ?? 0 }} – {{ $match->away_score ?? 0 }}
        </p>
        @if($match->hasPenaltyShootout())
          <p class="num mt-2 inline-flex items-center rounded-full bg-graphite px-3.5 py-1 text-xs font-bold tracking-wide text-lime">
            PK {{ $match->home_penalty_score }} – {{ $match->away_penalty_score }}
          </p>
        @endif
        <p class="mt-2 text-xs text-on-dark-muted" wire:loading>Menyimpan perubahan…</p>
      </div>

      <div class="space-y-3">
        <h2 class="text-lg font-semibold text-white sm:text-xl">
          {{ $match->awayTeam?->team?->name ?? 'TBA' }}
        </h2>
        @if(!$match->is_result_confirmed && !$isVolleyball)
          <div class="flex items-center justify-center gap-2">
            <button
              type="button"
              wire:click="adjustScore('away', -1)"
              wire:loading.attr="disabled"
              class="btn-tactile min-h-11 min-w-11 rounded-full border border-white/25 px-4 text-sm font-bold text-white hover:border-lime"
              aria-label="Kurangi skor away"
            >−1</button>
            <button
              type="button"
              wire:click="adjustScore('away', 1)"
              wire:loading.attr="disabled"
              class="btn-tactile min-h-11 min-w-11 rounded-full bg-lime px-4 text-sm font-bold text-midnight hover:bg-lime-hover"
              aria-label="Tambah skor away"
            >+1</button>
          </div>
        @endif
      </div>
    </div>

    @if(!$match->is_result_confirmed)
      <div class="mt-6 border-t border-white/15 pt-5">
        <p class="label mb-3">Ubah status pertandingan</p>
        <div class="flex flex-wrap gap-2">
          @foreach([
            'scheduled' => 'Terjadwal',
            'live' => 'LIVE',
            'break' => 'Istirahat',
            'postponed' => 'Ditunda',
            'cancelled' => 'Dibatalkan',
          ] as $code => $label)
            <button
              type="button"
              wire:click="updateMatchStatus('{{ $code }}')"
              wire:loading.attr="disabled"
              @class([
                'min-h-11 rounded-full px-4 text-xs font-semibold transition',
                'bg-live text-white' => $code === 'live' && $match->status === 'live',
                'bg-lime text-midnight' => $code !== 'live' && $match->status === $code,
                'border border-white/25 text-white hover:border-lime' => $match->status !== $code,
              ])
            >
              {{ $label }}
            </button>
          @endforeach
        </div>
      </div>
    @endif
  </section>

  @if($isVolleyball)
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="volleyball-heading">
      <h2 id="volleyball-heading" class="text-lg font-semibold text-midnight">Skor per set (Volleyball)</h2>
      @if($match->is_result_confirmed)
        <p class="mt-2 text-sm text-muted">Hasil sudah dikunci; perubahan skor set hanya melalui koreksi berizin dan tercatat.</p>
        <ul class="mt-4 divide-y divide-line-subtle">
          @foreach($match->sets as $set)
            <li class="num flex items-center justify-between py-3 text-sm font-semibold text-midnight">
              <span>Set {{ $set->set_number }}</span>
              <span>{{ $set->home_points }} – {{ $set->away_points }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <div class="mt-4 space-y-3">
          @for($setNumber = 1; $setNumber <= 5; $setNumber++)
            <div wire:key="volleyball-set-{{ $setNumber }}" class="grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-[auto_1fr_1fr_1fr_auto] sm:items-end">
              <p class="flex min-h-11 items-center text-sm font-semibold text-midnight">Set {{ $setNumber }}</p>
              <label class="block text-xs font-medium text-muted">
                Home poin
                <input type="number" min="0" max="65535" wire:model="sets.{{ $setNumber }}.home_points" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
              </label>
              <label class="block text-xs font-medium text-muted">
                Away poin
                <input type="number" min="0" max="65535" wire:model="sets.{{ $setNumber }}.away_points" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
              </label>
              <label class="block text-xs font-medium text-muted">
                Status
                <select wire:model="sets.{{ $setNumber }}.status" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                  <option value="pending">Pending</option>
                  <option value="live">Live</option>
                  <option value="finished">Finished</option>
                </select>
              </label>
              <button
                type="button"
                wire:click="saveSet({{ $setNumber }})"
                wire:loading.attr="disabled"
                class="min-h-11 rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle"
              >
                Simpan set {{ $setNumber }}
              </button>
            </div>
          @endfor
        </div>

        @if($canConfirm)
          <div class="mt-6">
            <x-ui.button type="button" wire:click="finalizeVolleyballMatch" wire:loading.attr="disabled">
              Kunci hasil volleyball
            </x-ui.button>
          </div>
        @endif
      @endif
    </section>
  @elseif(!$match->is_result_confirmed && $canConfirm)
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="finalize-heading">
      <h2 id="finalize-heading" class="text-lg font-semibold text-midnight">Finalisasi &amp; kunci hasil</h2>
      <p class="mt-1 text-sm text-muted">Setelah dikunci, klasemen dan bagan diperbarui otomatis. Perubahan selanjutnya hanya lewat koreksi berizin.</p>
      <form wire:submit="finalizeMatch" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
        <label class="block text-sm font-medium text-midnight">
          Skor {{ $match->homeTeam?->team?->name ?? 'Home' }} <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <input type="number" min="0" wire:model.live="homeScore" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </label>
        <label class="block text-sm font-medium text-midnight">
          Skor {{ $match->awayTeam?->team?->name ?? 'Away' }} <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <input type="number" min="0" wire:model.live="awayScore" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </label>

        @if((int) $homeScore === (int) $awayScore)
          <div class="grid gap-4 rounded-xl border border-line-subtle bg-page p-4 sm:col-span-2 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <p class="text-xs font-semibold uppercase tracking-[.06em] text-midnight">Skor Adu Penalti (PK)</p>
              <p class="mt-0.5 text-xs text-muted">
                @if($requiresWinner)
                  Wajib diisi karena skor utama seri pada babak gugur/final.
                @else
                  Opsional. Isi hanya jika pertandingan dilanjutkan ke adu penalti.
                @endif
              </p>
            </div>
            <label class="block text-sm font-medium text-midnight">
              PK {{ $match->homeTeam?->team?->name ?? 'Home' }}@if($requiresWinner) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif
              <input type="number" min="0" wire:model="homePenaltyScore" @if($requiresWinner) required @endif placeholder="0" class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-4">
            </label>
            <label class="block text-sm font-medium text-midnight">
              PK {{ $match->awayTeam?->team?->name ?? 'Away' }}@if($requiresWinner) <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif
              <input type="number" min="0" wire:model="awayPenaltyScore" @if($requiresWinner) required @endif placeholder="0" class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-4">
            </label>
          </div>
        @endif

        <div class="sm:col-span-2">
          <x-ui.button type="submit" wire:loading.attr="disabled">Kunci hasil</x-ui.button>
        </div>
      </form>
    </section>
  @endif

  {{-- Catat event pertandingan --}}
  @if(!$match->is_result_confirmed)
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="event-heading">
      <h2 id="event-heading" class="text-lg font-semibold text-midnight">Catat event pertandingan</h2>
      <form wire:submit="recordEvent" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <label class="block text-sm font-medium text-midnight">
          Tim <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <select wire:model.live="eventTeamId" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">Pilih tim</option>
            @if($match->home_team_competition_id)
              <option value="{{ $match->home_team_competition_id }}">{{ $match->homeTeam?->team?->name ?? 'Tim Kandang' }}</option>
            @endif
            @if($match->away_team_competition_id)
              <option value="{{ $match->away_team_competition_id }}">{{ $match->awayTeam?->team?->name ?? 'Tim Tandang' }}</option>
            @endif
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Jenis event <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <select wire:model="eventType" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="goal">Gol</option>
            <option value="yellow_card">Kartu kuning</option>
            <option value="red_card">Kartu merah</option>
            <option value="substitution">Pergantian</option>
            <option value="point">Poin</option>
            <option value="timeout">Timeout</option>
            <option value="other">Lainnya</option>
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Pemain (opsional)
          <select wire:model="rosterId" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3">
            <option value="">— Tanpa pemain spesifik —</option>
            @foreach($rosters as $roster)
              <option value="{{ $roster->id }}">#{{ $roster->jersey_number }} · {{ $roster->player?->full_name }}</option>
            @endforeach
          </select>
        </label>

        <label class="block text-sm font-medium text-midnight">
          Menit
          <input type="number" min="0" max="999" wire:model="clockMinute" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </label>

        <label class="block text-sm font-medium text-midnight">
          Period/set
          <input type="number" min="1" max="99" wire:model="periodNumber" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </label>

        <label class="block text-sm font-medium text-midnight">
          Catatan
          <input type="text" maxlength="500" wire:model="eventNote" class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        </label>

        <div class="sm:col-span-2 lg:col-span-3">
          <x-ui.button variant="secondary" type="submit" wire:loading.attr="disabled">Catat event</x-ui.button>
        </div>
      </form>
    </section>
  @endif

  {{-- Timeline event --}}
  @if($match->events->isNotEmpty())
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="timeline-heading">
      <h2 id="timeline-heading" class="text-lg font-semibold text-midnight">Timeline pertandingan</h2>
      <ol class="mt-3 divide-y divide-line-subtle">
        @foreach($match->events->sortByDesc('occurred_at') as $event)
          <li class="py-3 text-sm">
            <strong class="num text-midnight">{{ $event->occurred_at->timezone('Asia/Jakarta')->format('H:i') }}</strong>
            <span class="ml-3 font-medium text-midnight">{{ str_replace('_', ' ', ucfirst($event->event_type)) }}</span>
            <span class="ml-2 text-muted">
              {{ $event->teamCompetition?->team?->name }}
              {{ $event->clock_minute !== null ? ' · Menit '.$event->clock_minute : '' }}
              {{ $event->period_number !== null ? ' · Period '.$event->period_number : '' }}
              {{ $event->competitionRoster?->player?->full_name ? ' · '.$event->competitionRoster->player->full_name : '' }}
              {{ ! empty($event->event_data['note']) ? ' · '.$event->event_data['note'] : '' }}
            </span>
          </li>
        @endforeach
      </ol>
    </section>
  @endif

  {{-- Koreksi hasil final (jika sudah dikunci) --}}
  @if($match->is_result_confirmed && $canCorrect)
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="correction-heading">
      <h2 id="correction-heading" class="text-lg font-semibold text-midnight">Koreksi hasil final</h2>
      <form wire:submit="submitCorrection" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
        @if($isVolleyball)
          <p id="set-correction-note" class="text-sm text-muted sm:col-span-2">
            Isi seluruh set hasil koreksi secara berurutan. Kosongkan kedua poin set terakhir yang tidak dimainkan. Skor akhir dihitung dari set sesuai aturan pertandingan.
          </p>
          @foreach($correctionSets as $index => $setRow)
            <input type="hidden" name="sets[{{ $index }}][set_number]" value="{{ $setRow['set_number'] }}">
            <label class="block text-sm font-medium text-midnight">
              Set {{ $setRow['set_number'] }} home
              <input type="number" min="0" max="65535" wire:model="correctionSets.{{ $index }}.home_points" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
            </label>
            <label class="block text-sm font-medium text-midnight">
              Set {{ $setRow['set_number'] }} away
              <input type="number" min="0" max="65535" wire:model="correctionSets.{{ $index }}.away_points" class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
            </label>
          @endforeach
        @else
          <label class="block text-sm font-medium text-midnight">
            Skor home <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
            <input type="number" min="0" wire:model.live="correctionHomeScore" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </label>
          <label class="block text-sm font-medium text-midnight">
            Skor away <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
            <input type="number" min="0" wire:model.live="correctionAwayScore" required class="num mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
          </label>

          @if((int) $correctionHomeScore === (int) $correctionAwayScore)
            <div class="grid gap-4 rounded-xl border border-line-subtle bg-page p-4 sm:col-span-2 sm:grid-cols-2">
              <p class="text-xs font-semibold uppercase tracking-[.06em] text-midnight sm:col-span-2">
                Skor Adu Penalti (PK) {{ $requiresWinner ? '(wajib jika seri)' : '(opsional)' }}
              </p>
              <label class="block text-sm font-medium text-midnight">
                PK home
                <input type="number" min="0" wire:model="correctionHomePenaltyScore" @if($requiresWinner) required @endif placeholder="0" class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-4">
              </label>
              <label class="block text-sm font-medium text-midnight">
                PK away
                <input type="number" min="0" wire:model="correctionAwayPenaltyScore" @if($requiresWinner) required @endif placeholder="0" class="num mt-1.5 min-h-11 w-full rounded-xl border border-line bg-white px-4">
              </label>
            </div>
          @endif
        @endif

        <label class="block text-sm font-medium text-midnight sm:col-span-2">
          Alasan koreksi <span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>
          <textarea wire:model="correctionReason" minlength="5" maxlength="2000" required rows="3" class="mt-2 w-full rounded-xl border border-line bg-white p-3"></textarea>
        </label>

        <div class="sm:col-span-2">
          <x-ui.button variant="secondary" type="submit" wire:loading.attr="disabled">Simpan koreksi</x-ui.button>
        </div>
      </form>
    </section>
  @endif

  @if($match->resultRevisions->isNotEmpty())
    <section class="rounded-card border border-line bg-white p-6" aria-labelledby="revision-heading">
      <h2 id="revision-heading" class="text-lg font-semibold text-midnight">Riwayat koreksi</h2>
      <ul class="mt-3 divide-y divide-line-subtle">
        @foreach($match->resultRevisions as $revision)
          <li class="py-3 text-sm">
            <strong class="num text-midnight">{{ $revision->occurred_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</strong>
            <span class="mt-1 block text-muted">{{ $revision->reason }}</span>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
</div>
