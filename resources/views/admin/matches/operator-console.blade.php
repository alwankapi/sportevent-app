@extends('layouts.admin')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
  <nav aria-label="Pertandingan" class="flex flex-wrap items-center justify-between gap-2 text-sm font-semibold">
    <x-ui.icon-button icon="arrow-left" label="Kembali ke penugasan" :href="$endpoints['operatorHome']" wire:navigate />
    <div class="flex items-center gap-3">
      @if(! $isVolleyball)
        <x-ui.button variant="secondary" :href="route('internal.scores.summary.show', $match)" wire:navigate>
          <x-ui.icon name="file-text" /> Data &amp; laporan
        </x-ui.button>
      @endif
      <x-ui.action-menu id="match-tools" label="Menu pertandingan">
        <a href="{{ $endpoints['scoreConsole'] }}" wire:navigate>Konsol Skor &amp; Status</a>
        @if(! $isVolleyball && $canViewDsp)
          <a href="{{ $endpoints['dsp'] }}" wire:navigate>Susunan Pemain (DSP)</a>
        @endif
        @if($initialState['capabilities']['can_export_pdf'] ?? false)
          <a href="{{ $endpoints['exportPdf'] }}">Unduh PDF Match Summary</a>
        @endif
      </x-ui.action-menu>
    </div>
  </nav>

  <div>
    <p class="label">{{ $match->competition->event->name }} · {{ $match->competition->name }}</p>
    <h1 class="display mt-1 text-4xl text-midnight sm:text-5xl">Input Langsung Match Summary</h1>
  </div>

  @if($isVolleyball)
    <section class="rounded-card border border-line bg-white p-6">
      <h2 class="text-lg font-semibold text-midnight">Gunakan Konsol Skor Volleyball</h2>
      <p class="mt-2 text-sm text-muted">
        Cabang olahraga {{ $match->competition->sport->name }} menggunakan pencatatan skor per set. Gunakan Konsol Skor standar untuk mencatat skor set dan finalisasi.
      </p>
      <div class="mt-5">
        <x-ui.button href="{{ $endpoints['scoreConsole'] }}" wire:navigate>Buka Konsol Skor Volleyball</x-ui.button>
      </div>
    </section>
  @else
    <div
      x-data="window.matchOperatorConsole(@js(['endpoints' => $endpoints, 'initialState' => $initialState]))"
      x-cloak
      class="space-y-4"
    >
      <ol aria-label="Tahap Match Summary" class="grid grid-cols-3 gap-2 text-sm font-semibold text-muted">
        @foreach(['Persiapan', 'Kejadian', 'Hasil'] as $step)
          <li :aria-current="step === {{ $loop->iteration }} ? 'step' : null"
              class="border-b-2 border-line pb-2 aria-[current=step]:border-midnight aria-[current=step]:text-midnight">
            {{ $loop->iteration }}. {{ $step }}
          </li>
        @endforeach
      </ol>

      <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <div class="flex flex-wrap items-center gap-2" role="status">
          <span x-text="isOnline ? 'Terhubung' : 'Tanpa koneksi'" class="font-semibold"></span>
          <span x-show="!queue.length" class="text-success">Tersimpan</span>
          <span x-show="pendingQueueCount" class="num">Menunggu sinkron (<span x-text="pendingQueueCount"></span>)</span>
          <a x-show="failedQueueCount" href="#timeline-list-heading" class="inline-flex min-h-11 items-center gap-2 rounded-full px-3 font-semibold text-danger hover:bg-danger/10">
            <x-ui.icon name="alert-triangle" />
            <span>Gagal (<span x-text="failedQueueCount"></span>) · Periksa riwayat</span>
          </a>
        </div>
        <div x-show="isOnline" class="flex flex-wrap gap-2">
          <x-ui.button variant="secondary" x-show="pendingQueueCount" @click="syncQueue()" ::disabled="isSyncing">
            <span x-text="isSyncing ? 'Mengirim…' : 'Kirim antrean'"></span>
          </x-ui.button>
          <x-ui.button variant="secondary" @click="refreshState(false)" ::disabled="isLoadingState">
            <x-ui.icon name="refresh-cw" />
            <span x-text="isLoadingState ? 'Memuat…' : 'Muat ulang'"></span>
          </x-ui.button>
        </div>
        <p x-show="!isOnline" class="text-muted">Kejadian akan dikirim saat terhubung kembali. Mulai babak, akhiri babak, dan kunci hasil perlu koneksi.</p>
      </div>

      {{-- Pesan feedback / error --}}
      <div
        x-show="loadError"
        x-cloak
        role="alert"
        class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger"
      >
        <span x-text="loadError"></span>
        <x-ui.button variant="secondary" @click="refreshState(false)" class="min-h-11 px-4 text-xs">Coba lagi</x-ui.button>
      </div>

      <p x-show="!canRecord && actionMessage" role="status" class="text-sm font-semibold text-success" x-text="actionMessage"></p>
      <p x-show="!canRecord && actionError" role="alert" class="text-sm font-semibold text-danger" x-text="actionError"></p>

      {{-- Papan skor & kontrol babak --}}
      <section class="on-dark rounded-[28px] bg-midnight p-5 text-white sm:p-7" aria-label="Papan skor dan jam pertandingan">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap items-center gap-2.5">
            <span
              x-show="match.status === 'live'"
              x-cloak
              class="inline-flex items-center gap-1.5 rounded-full bg-live px-3 py-1 text-xs font-bold uppercase tracking-wider text-white"
            >
              <span class="size-2 rounded-full bg-white" aria-hidden="true"></span>
              <span>LIVE</span>
            </span>
            <span
              x-show="match.status === 'finished'"
              x-cloak
              class="inline-flex items-center rounded-full bg-lime px-3 py-1 text-xs font-bold uppercase tracking-wider text-midnight"
            >
              Selesai
            </span>
            <span
              x-show="match.status !== 'live' && match.status !== 'finished'"
              class="inline-flex items-center rounded-full border border-white/25 px-3 py-1 text-xs font-bold uppercase tracking-wider text-white"
              x-text="match.status === 'break' ? 'Istirahat' : (match.status === 'postponed' ? 'Ditunda' : (match.status === 'cancelled' ? 'Dibatalkan' : (match.status === 'suspended' ? 'Dihentikan sementara' : 'Terjadwal')))"
            ></span>

            <span class="text-xs text-on-dark-muted">
              <span x-text="match.sport_name"></span>
              <template x-if="match.match_number">
                <span> · NP <span class="num" x-text="match.match_number"></span></span>
              </template>
              <template x-if="match.is_dsp_locked">
                <span> · DSP Terkunci</span>
              </template>
            </span>
          </div>

          <div x-show="activePeriod" class="flex items-center gap-2 rounded-full bg-graphite px-4 py-1.5">
            <x-ui.icon name="clock" class="text-lime" />
            <span class="display num text-xl text-lime" x-text="liveTimerText"></span>
            <span
              x-show="liveStoppageLabel"
              x-cloak
              class="num text-xs font-bold text-white"
              x-text="liveStoppageLabel"
            ></span>
          </div>
        </div>

        <div class="mt-6 grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 text-center sm:gap-6">
          <div>
            <p class="label">Kandang</p>
            <h2 class="mt-1 text-sm font-semibold wrap-anywhere text-white sm:text-xl" x-text="match.home_team_name || 'Belum ditentukan'"></h2>
          </div>

          <div>
            <p class="display num text-5xl text-white sm:text-7xl">
              <span x-text="match.home_score == null && preparing ? 'VS' : displayedHomeScore + ' – ' + displayedAwayScore"></span>
            </p>
            <p
              x-show="pendingHomeDelta > 0 || pendingAwayDelta > 0"
              x-cloak
              class="mt-1 max-w-28 text-xs text-lime"
            >
              Termasuk gol dalam antrean lokal
            </p>
            <p
              x-show="match.home_penalty_score !== null && match.away_penalty_score !== null"
              x-cloak
              class="num mt-2 inline-flex rounded-full bg-graphite px-3 py-1 text-xs font-bold text-lime"
            >
              PK <span x-text="match.home_penalty_score"></span> – <span x-text="match.away_penalty_score"></span>
            </p>
          </div>

          <div>
            <p class="label">Tandang</p>
            <h2 class="mt-1 text-sm font-semibold wrap-anywhere text-white sm:text-xl" x-text="match.away_team_name || 'Belum ditentukan'"></h2>
          </div>
        </div>

        <div x-show="!match.is_result_confirmed" class="mt-5 space-y-3 border-t border-white/15 pt-4 text-sm">
          <div x-show="preparing || !lineupsReady" class="space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="font-semibold">Periksa Susunan Pemain (DSP)</p>
              @if($canViewDsp)
                <x-ui.button variant="ghost" x-show="lineupsReady && preparing" :href="$endpoints['dsp']" wire:navigate>
                  <x-ui.icon name="users" /> Lihat DSP
                </x-ui.button>
              @endif
            </div>
            @foreach(['home' => 'Kandang', 'away' => 'Tandang'] as $side => $label)
              <p class="flex justify-between gap-3 text-on-dark-muted">
                <span class="wrap-anywhere" x-text="match.{{ $side }}_team_name || '{{ $label }}'"></span>
                <strong class="shrink-0 text-white" x-text="matchState.lineups.{{ $side }}.has_dsp ? matchState.lineups.{{ $side }}.players.length + ' pemain' : 'Belum diisi'"></strong>
              </p>
            @endforeach
            <p x-show="!lineupsReady && match.is_dsp_locked">DSP sudah terkunci. Hubungi admin untuk tim yang belum memiliki DSP.</p>
            <div x-show="!lineupsReady && !match.is_dsp_locked">
              <p class="mb-3">Simpan DSP kedua tim sebelum memulai babak pertama.</p>
              @if($canViewDsp)
                <x-ui.button href="{{ $endpoints['dsp'] }}" wire:navigate>Lengkapi DSP</x-ui.button>
              @else
                <p>Minta petugas DSP melengkapi susunan pemain, lalu muat ulang.</p>
              @endif
            </div>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="max-w-xl text-on-dark-muted" role="status">
              <p x-show="preparing && canStartPeriod">Mulai babak saat peluit berbunyi. Setelah itu, DSP terkunci dan waktu tercatat otomatis.</p>
              <p x-show="activePeriod" x-text="'Babak ' + activePeriod?.period_number + ' sedang berjalan. Akhiri saat peluit akhir babak berbunyi.'"></p>
              <p x-show="atHalftime">Catat pergantian saat istirahat, jika ada. Mulai babak 2 saat permainan dilanjutkan.</p>
              <p x-show="readyForReview">Periksa skor dan riwayat kejadian sebelum mengunci hasil.</p>
              <p x-show="!preparing && !activePeriod && !atHalftime && !readyForReview && canStartPeriod">Mulai babak saat permainan dilanjutkan. Untuk kejadian sebelumnya, isi waktunya secara manual.</p>
              <p x-show="canStartPeriod && nextPeriodNumber > match.periods_configured">Perpanjangan waktu: 2 × <span class="num" x-text="match.extra_time_minutes"></span> menit.</p>
              <p x-show="['suspended', 'postponed', 'cancelled'].includes(match.status)">Periksa status pertandingan di Konsol Skor sebelum melanjutkan.</p>
            </div>
            <x-ui.button x-show="activePeriod" variant="ghost" @click="endActivePeriod()" ::disabled="periodBusy || !isOnline">
              <span x-text="periodBusy ? 'Memproses…' : 'Akhiri Babak ' + activePeriod?.period_number"></span>
            </x-ui.button>
            <x-ui.button x-show="canStartPeriod" @click="startPeriod(nextPeriodNumber)" ::disabled="periodBusy || finalizeBusy || !isOnline">
              <span x-text="periodBusy ? 'Memproses…' : 'Mulai Babak ' + nextPeriodNumber"></span>
            </x-ui.button>
          </div>
        </div>
      </section>

      <section x-show="canRecord" class="rounded-card border border-line bg-white p-4 sm:p-6" aria-labelledby="quick-input-heading">
        <x-ui.button variant="secondary" x-show="readyForReview" @click="lateEntryOpen = !lateEntryOpen" ::aria-expanded="lateEntryOpen" aria-controls="event-input">
          <x-ui.icon name="plus" x-show="!lateEntryOpen" />
          <x-ui.icon name="x" x-show="lateEntryOpen" />
          <span x-text="lateEntryOpen ? 'Tutup formulir kejadian' : 'Catat kejadian yang terlewat'"></span>
        </x-ui.button>
        <div id="event-input" x-show="!readyForReview || lateEntryOpen">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 id="quick-input-heading" class="text-lg font-semibold text-midnight">Catat kejadian</h2>
              <p class="mt-1 text-sm text-muted">Pilih kejadian, tim, lalu pemain. Tekan Simpan untuk mencatat.</p>
            </div>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Jenis kejadian">
              @foreach(['goal' => 'Gol', 'card' => 'Kartu', 'substitution' => 'Pergantian'] as $tab => $label)
                <button type="button" :aria-pressed="activeTab === '{{ $tab }}'" @click="switchTab('{{ $tab }}')"
                  class="min-h-11 rounded-full border border-line px-3 text-sm font-semibold aria-pressed:border-midnight aria-pressed:bg-midnight aria-pressed:text-lime">
                  {{ $label }}
                </button>
              @endforeach
            </div>
          </div>

          <div class="mt-4 grid grid-cols-2 gap-3" role="group" aria-label="Pilih tim">
            @foreach(['home' => 'Kandang', 'away' => 'Tandang'] as $side => $label)
              <button type="button" @click="selectTeam(match.{{ $side }}_team_competition_id)"
                :aria-pressed="selectedTeamSide === '{{ $side }}'"
                class="min-h-12 rounded-xl border border-line px-3 py-2 text-left text-midnight aria-pressed:border-midnight aria-pressed:bg-midnight aria-pressed:text-white">
                <span class="block text-xs">{{ $label }}</span>
                <span class="block text-sm font-semibold wrap-anywhere" x-text="match.{{ $side }}_team_name || 'Belum ditentukan'"></span>
              </button>
            @endforeach
          </div>

          <div x-show="activeTab === 'substitution'" class="mt-3">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-midnight">
              <input type="checkbox" x-model="isHalftimeInput" class="dsp-checkbox size-4">
              Pergantian saat turun minum (HT)
            </label>
          </div>
          <div x-show="!isHalftimeInput" class="mt-3 rounded-xl bg-page px-3 py-2 text-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="num font-semibold" x-text="activePeriod && !manualTimeMode ? 'Babak ' + periodInput + ' · Menit ' + formatEventMinute(buildTimePayload()) + ' (otomatis)' : 'Waktu kejadian' "></span>
              <button type="button" x-show="activePeriod" :aria-expanded="manualTimeMode" aria-controls="event-time"
                @click="manualTimeMode ? resetEventTime() : manualTimeMode = true"
                class="min-h-11 rounded-full border border-line bg-white px-3 font-semibold hover:bg-line-subtle"
                x-text="manualTimeMode ? 'Gunakan waktu otomatis' : 'Koreksi menit'"></button>
            </div>
            <div id="event-time" x-show="manualTimeMode || !activePeriod" class="mt-2 space-y-2 pb-2">
              <p class="text-sm text-muted" x-text="activePeriod ? 'Koreksi berlaku untuk kejadian ini saja.' : 'Jam tidak berjalan. Isi babak dan menit saat kejadian berlangsung.'"></p>
              <div class="grid grid-cols-3 gap-2">
                @foreach([['Babak', 'periodInput', 1, 6], ['Menit', 'minuteInput', 0, 999], ['Tambahan', 'stoppageInput', 0, 99]] as [$label, $model, $min, $max])
                  <label class="text-xs font-medium text-muted">{{ $label }}
                    <input type="number" inputmode="numeric" min="{{ $min }}" max="{{ $max }}" x-model="{{ $model }}"
                      @input="manualTimeMode = true; actionError = ''" aria-describedby="time-error"
                      class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-2 text-base text-midnight">
                  </label>
                @endforeach
              </div>
              <p id="time-error" x-show="manualTimeMode && timeError" class="text-danger" x-text="timeError"></p>
            </div>
          </div>

          {{-- TAB 1: GOL --}}
          <div x-show="activeTab === 'goal'" class="mt-5 space-y-4">
            <template x-if="!hasTeamDsp(selectedTeamId)">
              <x-ui.empty-state title="DSP tim ini belum ada" text="Simpan Susunan Pemain (DSP) sebelum mencatat gol untuk tim ini." />
            </template>

            <template x-if="hasTeamDsp(selectedTeamId)">
              <div class="space-y-4">
                <div>
                  <p class="text-sm font-semibold text-midnight">Pilih Pencetak Gol (pemain di lapangan)</p>
                  <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <template x-for="player in onPitchPlayers" :key="'goal-' + player.competition_roster_id">
                      <button
                        type="button"
                        @click="goalScorerId = player.competition_roster_id; if (Number(goalAssistId) === Number(goalScorerId)) goalAssistId = ''"
                        :aria-pressed="Number(goalScorerId) === Number(player.competition_roster_id)"
                        class="flex min-h-12 items-center gap-2 rounded-xl border px-3 py-2 text-left text-sm transition"
                        :class="Number(goalScorerId) === Number(player.competition_roster_id)
                          ? 'border-midnight bg-lime font-bold text-midnight'
                          : 'border-line bg-white text-midnight hover:border-midnight'"
                      >
                        <span class="num inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-midnight text-xs font-bold text-lime" x-text="player.jersey_number || '-'"></span>
                        <span class="min-w-0 flex-1 wrap-anywhere" x-text="player.full_name"></span>
                      </button>
                    </template>
                  </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                  <label class="flex min-h-11 items-center gap-2.5 rounded-xl border border-line bg-page px-4 text-sm font-medium text-midnight">
                    <input type="checkbox" x-model="goalOwnGoal" class="dsp-checkbox size-4">
                    <span>Gol bunuh diri</span>
                  </label>

                  <label x-show="!goalOwnGoal" class="block min-w-0 text-xs font-medium text-muted">
                    Assist (opsional)
                    <select x-model="goalAssistId" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                      <option value="">— Tanpa assist —</option>
                      <template x-for="player in onPitchPlayers" :key="'assist-' + player.competition_roster_id">
                        <option
                          :value="player.competition_roster_id"
                          :disabled="Number(player.competition_roster_id) === Number(goalScorerId)"
                          x-text="'#' + (player.jersey_number || '-') + ' ' + player.full_name"
                        ></option>
                      </template>
                    </select>
                  </label>
                </div>

                <x-ui.button @click="submitGoal()" class="min-h-12 w-full text-sm font-bold sm:w-auto sm:px-8">
                  <span x-text="goalOwnGoal ? 'Simpan gol untuk ' + (selectedTeamSide === 'home' ? match.away_team_name : match.home_team_name) : 'Simpan gol untuk ' + selectedTeamName"></span>
                </x-ui.button>
              </div>
            </template>
          </div>

          {{-- TAB 2: KARTU --}}
          <div x-show="activeTab === 'card'" x-cloak class="mt-5 space-y-4">
            <div class="grid grid-cols-2 gap-3">
              <button
                type="button"
                :aria-pressed="cardType === 'yellow_card'"
                @click="cardType = 'yellow_card'; confirmSecondYellowPending = false"
                class="min-h-12 rounded-full border px-4 text-sm font-semibold transition"
                :class="cardType === 'yellow_card' ? 'border-midnight bg-lime text-midnight' : 'border-line bg-white text-midnight hover:bg-line-subtle'"
              >
                Kartu Kuning
              </button>
              <button
                type="button"
                :aria-pressed="cardType === 'red_card'"
                @click="cardType = 'red_card'; confirmSecondYellowPending = false"
                class="min-h-12 rounded-full border px-4 text-sm font-semibold transition"
                :class="cardType === 'red_card' ? 'border-danger bg-danger text-white' : 'border-line bg-white text-midnight hover:bg-line-subtle'"
              >
                Kartu Merah
              </button>
            </div>

            <template x-if="!hasTeamDsp(selectedTeamId)">
              <x-ui.empty-state title="DSP tim ini belum ada" text="Simpan Susunan Pemain (DSP) sebelum mencatat kartu untuk tim ini." />
            </template>

            <template x-if="hasTeamDsp(selectedTeamId)">
              <div class="space-y-4">
                <div>
                  <p class="text-sm font-semibold text-midnight">Pilih Pemain DSP (inti atau cadangan)</p>
                  <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <template x-for="player in cardEligiblePlayers" :key="'card-' + player.competition_roster_id">
                      <button
                        type="button"
                        @click="cardPlayerId = player.competition_roster_id; confirmSecondYellowPending = false"
                        :aria-pressed="Number(cardPlayerId) === Number(player.competition_roster_id)"
                        class="flex min-h-12 items-center justify-between gap-2 rounded-xl border px-3 py-2 text-left text-sm transition"
                        :class="Number(cardPlayerId) === Number(player.competition_roster_id)
                          ? 'border-midnight bg-lime font-bold text-midnight'
                          : 'border-line bg-white text-midnight hover:border-midnight'"
                      >
                        <span class="flex min-w-0 items-center gap-2">
                          <span class="num inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-midnight text-xs font-bold text-lime" x-text="player.jersey_number || '-'"></span>
                          <span class="wrap-anywhere" x-text="player.full_name"></span>
                        </span>
                        <span
                          x-show="player.yellow_count >= 1"
                          class="shrink-0 rounded-full border border-midnight/25 bg-page px-2 py-0.5 text-[11px] font-bold text-midnight"
                        >
                          1 kuning
                        </span>
                      </button>
                    </template>
                  </div>
                </div>

                {{-- Konfirmasi kartu kuning kedua --}}
                <div
                  x-show="confirmSecondYellowPending || isSelectedCardPlayerSecondYellow"
                  x-cloak
                  class="rounded-card border border-danger/40 bg-danger/10 p-4 text-sm text-danger"
                >
                  <p class="font-semibold">Konfirmasi Kartu Kuning Kedua</p>
                  <p class="mt-1">
                    Pemain ini sudah menerima 1 kartu kuning. Mencatat kartu kuning kedua otomatis mengeluarkan pemain (kartu merah).
                  </p>
                  <div x-show="confirmSecondYellowPending" class="mt-3 flex flex-wrap gap-2">
                    <button
                      type="button"
                      @click="submitCard(true)"
                      class="min-h-11 rounded-full bg-danger px-5 text-xs font-bold text-white"
                    >
                      Ya, Catat Kuning Kedua (Kartu Merah)
                    </button>
                    <button
                      type="button"
                      @click="confirmSecondYellowPending = false"
                      class="min-h-11 rounded-full border border-line bg-white px-4 text-xs font-semibold text-midnight"
                    >
                      Batal
                    </button>
                  </div>
                </div>

                <x-ui.button
                  x-show="!confirmSecondYellowPending"
                  @click="submitCard(false)"
                  class="min-h-12 w-full text-sm font-bold sm:w-auto sm:px-8"
                >
                  <span x-text="cardType === 'red_card' ? 'Simpan Kartu Merah' : 'Simpan Kartu Kuning'"></span>
                </x-ui.button>
              </div>
            </template>
          </div>

          {{-- TAB 3: PERGANTIAN --}}
          <div x-show="activeTab === 'substitution'" x-cloak class="mt-5 space-y-4">
            <template x-if="!hasTeamDsp(selectedTeamId)">
              <x-ui.empty-state title="DSP tim ini belum ada" text="Simpan Susunan Pemain (DSP) sebelum mencatat pergantian." />
            </template>

            <template x-if="hasTeamDsp(selectedTeamId)">
              <div class="space-y-4">
                <div>
                  <span class="text-sm text-muted" x-text="match.allow_reentry ? 'Regulasi: pergantian bebas (pemain keluar boleh masuk lagi).' : 'Regulasi: pemain keluar tidak dapat masuk kembali.'"></span>
                </div>

                <div class="space-y-3">
                  <template x-for="(pair, index) in subPairs" :key="'sub-pair-' + index">
                    <div class="grid gap-3 rounded-xl border border-line bg-page p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                      <label class="block min-w-0 text-xs font-medium text-muted">
                        Pemain Keluar (di lapangan)
                        <select x-model="pair.out_roster_id" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                          <option value="">Pilih pemain keluar</option>
                          <template x-for="player in subOutEligiblePlayers" :key="'out-' + index + '-' + player.competition_roster_id">
                            <option :value="player.competition_roster_id" x-text="'#' + (player.jersey_number || '-') + ' ' + player.full_name"></option>
                          </template>
                        </select>
                      </label>

                      <label class="block min-w-0 text-xs font-medium text-muted">
                        Pemain Masuk (<span x-text="match.allow_reentry ? 'cadangan / eks lapangan' : 'cadangan'"></span>)
                        <select x-model="pair.in_roster_id" class="mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
                          <option value="">Pilih pemain masuk</option>
                          <template x-for="player in subInEligiblePlayers" :key="'in-' + index + '-' + player.competition_roster_id">
                            <option :value="player.competition_roster_id" x-text="'#' + (player.jersey_number || '-') + ' ' + player.full_name"></option>
                          </template>
                        </select>
                      </label>

                      <button
                        type="button"
                        x-show="subPairs.length > 1"
                        @click="removeSubPair(index)"
                        class="min-h-11 rounded-full border border-line bg-white px-4 text-xs font-semibold text-danger hover:bg-danger/10"
                      >
                        Hapus
                      </button>
                    </div>
                  </template>
                </div>

                <div class="flex flex-wrap gap-3">
                  <x-ui.button variant="secondary" @click="addSubPair()" class="min-h-11 px-4 text-xs">
                    <x-ui.icon name="plus" />
                    <span>Tambah Pasangan</span>
                  </x-ui.button>

                  <x-ui.button @click="submitSubstitutions()" class="min-h-12 px-7 text-sm font-bold">
                    Simpan Pergantian
                  </x-ui.button>
                </div>
              </div>
            </template>
          </div>
        </div>
        <p x-show="actionError" role="alert" class="mt-3 text-sm font-semibold text-danger" x-text="actionError"></p>
        <p x-show="actionMessage" role="status" class="mt-3 text-sm font-semibold text-success" x-text="actionMessage"></p>
        <a x-show="failedQueueCount" href="#timeline-list-heading" class="mt-2 inline-flex min-h-11 items-center gap-2 rounded-full px-3 text-sm font-semibold text-danger hover:bg-danger/10">
          <x-ui.icon name="alert-triangle" /> Ada kejadian gagal dikirim. Periksa riwayat.
        </a>
      </section>

      {{-- Status sesudah pertandingan dikunci --}}
      <section
        x-show="match.is_result_confirmed"
        x-cloak
        class="rounded-card border border-success/30 bg-success/10 p-5 sm:p-6"
      >
        <h2 class="text-lg font-semibold text-success">Hasil Pertandingan Telah Dikunci</h2>
        <p class="mt-1 text-sm text-midnight">
          Hanya admin berizin yang dapat memfinalkan laporan.
          <template x-if="matchState.summary.latest">
            <span>
              Status ringkasan terbaru:
              <strong class="uppercase" x-text="matchState.summary.latest.status"></strong>
              (Versi <span class="num" x-text="matchState.summary.latest.version"></span>).
            </span>
          </template>
        </p>
        <div class="mt-4 flex flex-wrap gap-3">
          <x-ui.button href="{{ route('internal.scores.summary.show', $match) }}" wire:navigate>Periksa Match Summary</x-ui.button>
          <template x-if="capabilities.can_export_pdf">
            <x-ui.button variant="secondary" href="{{ $endpoints['exportPdf'] }}" class="min-h-11 px-4 text-sm">
              <x-ui.icon name="file-text" />
              <span>Unduh PDF Match Summary</span>
            </x-ui.button>
          </template>
          <a href="{{ $endpoints['scoreConsole'] }}" wire:navigate class="inline-flex min-h-11 items-center rounded-full border border-line bg-white px-4 text-sm font-semibold text-midnight hover:bg-line-subtle">
            Lihat di Konsol Skor
          </a>
        </div>
      </section>

      {{-- Antrean & Timeline Kejadian --}}
      <section class="rounded-card border border-line bg-white p-5 sm:p-6" aria-labelledby="timeline-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 id="timeline-list-heading" tabindex="-1" class="scroll-mt-24 text-lg font-semibold text-midnight">Riwayat kejadian</h2>
          <button
            type="button"
            x-show="failedQueueCount > 0"
            x-cloak
            @click="retryAllFailed()"
            class="min-h-11 rounded-full border border-danger/30 bg-danger/10 px-4 text-xs font-semibold text-danger hover:bg-danger/20"
          >
            Kirim Ulang yang Gagal
          </button>
        </div>

        <div x-show="timelineEvents.length === 0" class="mt-4">
          <x-ui.empty-state title="Belum ada kejadian tercatat" text="Gol, kartu, dan pergantian yang disimpan akan muncul di sini." />
        </div>

        <ul x-show="timelineEvents.length > 0" class="mt-4 divide-y divide-line-subtle">
          <template x-for="ev in timelineEvents" :key="ev.id">
            <li class="flex flex-wrap items-start justify-between gap-3 py-3 text-sm">
              <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="num inline-flex min-w-10 items-center justify-center rounded-full bg-midnight px-2.5 py-0.5 text-xs font-bold text-lime" x-text="formatEventMinute(ev)"></span>
                  <span class="font-semibold text-midnight" :class="ev.voided_at ? 'line-through text-muted' : ''" x-text="formatEventLabel(ev)"></span>
                  <span class="text-xs text-muted" x-text="teamNameById(ev.team_competition_id)"></span>

                  {{-- Status badge simpan --}}
                  <template x-if="!ev._is_queued && !ev.voided_at">
                    <span class="inline-flex items-center rounded-full border border-success/30 bg-success/10 px-2.5 py-0.5 text-[11px] font-semibold text-success">
                      Tersimpan
                    </span>
                  </template>
                  <template x-if="ev._is_queued && (ev._queue_status === 'pending' || ev._queue_status === 'syncing')">
                    <span class="inline-flex items-center rounded-full border border-midnight/25 bg-page px-2.5 py-0.5 text-[11px] font-semibold text-midnight">
                      Menunggu sinkron
                    </span>
                  </template>
                  <template x-if="ev._is_queued && ev._queue_status === 'failed'">
                    <span class="inline-flex items-center rounded-full border border-danger/30 bg-danger/10 px-2.5 py-0.5 text-[11px] font-semibold text-danger">
                      Gagal
                    </span>
                  </template>
                  <template x-if="ev.voided_at">
                    <span class="inline-flex items-center rounded-full border border-line bg-page px-2.5 py-0.5 text-[11px] font-semibold text-muted">
                      Dibatalkan
                    </span>
                  </template>
                </div>

                <p class="text-midnight" :class="ev.voided_at ? 'line-through text-muted' : ''" x-text="formatEventDetail(ev)"></p>
                <p x-show="ev.voided_at && ev.void_reason" class="text-xs text-danger" x-text="'Alasan batal: ' + ev.void_reason"></p>
                <p x-show="ev._is_queued && ev._queue_error" class="text-xs text-danger" x-text="ev._queue_error"></p>
              </div>

              <div class="flex shrink-0 items-center gap-2">
                <template x-if="!ev._is_queued && !ev.voided_at && !match.is_result_confirmed">
                  <button
                    type="button"
                    @click="openVoidDialog(ev)"
                    class="min-h-11 rounded-full border border-line bg-white px-3.5 text-xs font-semibold text-danger hover:bg-danger/10"
                  >
                    Batalkan
                  </button>
                </template>
                <template x-if="ev._is_queued && ev._queue_status === 'failed'">
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      @click="retryQueueItem(ev._queue_id)"
                      class="min-h-11 rounded-full border border-line bg-white px-3 text-xs font-semibold text-midnight hover:bg-line-subtle"
                    >
                      Coba Lagi
                    </button>
                    <button
                      type="button"
                      @click="discardQueueItem(ev._queue_id)"
                      class="min-h-11 rounded-full border border-danger/30 bg-white px-3 text-xs font-semibold text-danger hover:bg-danger/10"
                    >
                      Hapus
                    </button>
                  </div>
                </template>
              </div>
            </li>
          </template>
        </ul>
      </section>

      {{-- Selesai pertandingan / konfirmasi hasil --}}
      <section
        x-show="readyForReview && capabilities.can_confirm_result"
        class="rounded-card border border-line bg-white p-5 sm:p-6"
        aria-labelledby="finish-match-heading"
      >
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 id="finish-match-heading" class="text-lg font-semibold text-midnight">Periksa hasil akhir</h2>
            <p class="mt-1 text-xs text-muted">
              Skor akhir <span class="num font-semibold text-midnight" x-text="displayedHomeScore + ' – ' + displayedAwayScore"></span>. Setelah dikunci, hasil memperbarui klasemen atau bagan. Laporan masih berupa draf.
            </p>
          </div>

          <x-ui.button
            variant="secondary"
            @click="finalizeOpen = !finalizeOpen"
            ::aria-expanded="finalizeOpen"
            ::disabled="queue.length > 0 || !isOnline || periodBusy"
            class="min-h-11 px-4 text-xs"
          >
            <x-ui.icon name="lock" />
            <span x-text="finalizeOpen ? 'Tutup' : 'Lanjut ke konfirmasi'"></span>
          </x-ui.button>
        </div>

        <p x-show="pendingQueueCount > 0 || failedQueueCount > 0" x-cloak class="mt-2 text-xs font-semibold text-danger">
          Sinkronkan atau bereskan seluruh antrean kejadian terlebih dahulu sebelum menyelesaikan pertandingan.
        </p>

        <div x-show="finalizeOpen" x-cloak class="mt-4 space-y-4 border-t border-line-subtle pt-4">
          <div x-show="needPenaltyForFinalize" x-cloak class="grid gap-4 rounded-xl border border-line bg-page p-4 sm:grid-cols-2">
            <p class="text-xs font-semibold text-midnight sm:col-span-2">Skor Adu Penalti (PK)</p>
            <label class="block min-w-0 text-xs font-medium text-muted">
              PK <span x-text="match.home_team_name"></span>
              <input type="number" min="0" x-model="penaltyHomeInput" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
            </label>
            <label class="block min-w-0 text-xs font-medium text-muted">
              PK <span x-text="match.away_team_name"></span>
              <input type="number" min="0" x-model="penaltyAwayInput" class="num mt-1 min-h-11 w-full rounded-xl border border-line bg-white px-3 text-sm text-midnight">
            </label>
          </div>

          <div class="flex flex-wrap gap-3">
            <x-ui.button @click="finalizeMatchResult()" ::disabled="finalizeBusy || queue.length > 0 || !isOnline || periodBusy" class="min-h-12 px-6 text-sm font-bold">
              <span x-text="finalizeBusy ? 'Mengunci hasil…' : 'Kunci hasil pertandingan'"></span>
            </x-ui.button>
          </div>
        </div>
      </section>

      <p x-show="readyForReview && !capabilities.can_confirm_result" class="text-sm text-muted">Setelah memeriksa kejadian, minta petugas berwenang mengunci hasil pertandingan.</p>

      {{-- Dialog Pembatalan Kejadian (Void) --}}
      <dialog
        x-ref="voidDialog"
        aria-labelledby="void-dialog-title"
        class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-card border border-line bg-white p-6 text-midnight backdrop:bg-midnight/70"
      >
        <h3 id="void-dialog-title" class="text-lg font-semibold text-midnight">Batalkan Kejadian Pertandingan</h3>
        <p class="mt-1 text-sm text-muted">
          Kejadian tidak akan dihapus permanen, melainkan ditandai batal dengan alasan yang tersimpan pada riwayat audit.
        </p>

        <div class="mt-4 space-y-3">
          <label class="block text-sm font-medium text-midnight">
            Alasan pembatalan <span class="text-danger">*</span>
            <textarea
              x-model="voidReason"
              rows="3"
              minlength="3"
              maxlength="1000"
              placeholder="Contoh: Salah pilih nomor punggung pemain"
              class="mt-1.5 w-full rounded-xl border border-line bg-white p-3 text-sm text-midnight"
            ></textarea>
          </label>
          <p x-show="voidError" class="text-xs font-semibold text-danger" x-text="voidError"></p>
        </div>

        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
          <x-ui.button variant="secondary" @click="closeVoidDialog()">Tutup</x-ui.button>
          <button
            type="button"
            @click="confirmVoidEvent()"
            :disabled="voidBusy"
            class="min-h-11 rounded-full bg-danger px-5 text-xs font-bold text-white disabled:opacity-50"
          >
            <span x-text="voidBusy ? 'Membatalkan…' : 'Simpan Pembatalan'"></span>
          </button>
        </div>
      </dialog>
    </div>
  @endif
</div>
@endsection
