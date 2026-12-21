<div wire:poll.15s class="space-y-6">
  @forelse($matches as $match)
    @php
      $selection = ['event' => $match->competition->event_id, 'competition' => $match->competition_id];
      $teams = ['home' => $match->homeTeam, 'away' => $match->awayTeam];
      $clock = $clocks[$match->id];
    @endphp
    <article wire:key="live-{{ $match->id }}" x-data="{ panel: 'summary', side: 'home' }"
             class="overflow-hidden rounded-card border border-line bg-white text-midnight">
      <header class="on-dark bg-midnight p-4 text-white sm:p-6">
        <div class="flex items-center gap-2">
          <div class="mr-auto min-w-0 wrap-anywhere">
            <h2 class="font-semibold">{{ $match->competition->name }}</h2>
            <p class="text-sm text-on-dark-muted">{{ $match->competition->event->name }}@if($match->venue?->venue) · {{ $match->venue->venue->name }}@endif</p>
          </div>
          <x-ui.icon-button icon="list-ordered" label="Klasemen" :href="route('public.klasemen', $selection)" />
          <x-ui.icon-button icon="calendar" label="Jadwal pertandingan" :href="route('public.pertandingan', $selection)" />
        </div>

        <div class="my-7 grid grid-cols-[1fr_auto_1fr] items-start gap-2 text-center sm:my-10 sm:gap-6">
          @foreach($teams as $side => $participant)
            @php
              $team = $participant?->team;
              $name = $team?->name ?? 'Belum ditentukan';
              $logo = $team?->logo_path && in_array($participant->status, ['active', 'approved'], true)
                  ? route('public.teams.logo', $participant) : null;
            @endphp
            <div class="min-w-0">
              <x-match.team-logo :team="['name' => $name, 'logo' => $logo, 'initials' => mb_strtoupper(mb_substr($team?->short_name ?: $name, 0, 2))]" />
              <p class="mt-3 text-sm font-bold wrap-anywhere uppercase sm:text-lg">{{ $name }}</p>
            </div>
            @if($loop->first)
              <div class="flex flex-col items-center gap-2" aria-live="polite" aria-atomic="true">
                <p class="display num flex items-center gap-2 text-5xl sm:gap-4 sm:text-8xl">
                  {{ $match->home_score ?? '–' }} <span class="text-2xl text-on-dark-muted">:</span> {{ $match->away_score ?? '–' }}
                </p>
                @if($clock['clock_minute'] !== null)
                  <span class="num text-lg font-bold text-lime">{{ $clock['clock_minute'] }}{{ $clock['stoppage_minute'] ? '+'.$clock['stoppage_minute'] : '' }}′</span>
                @endif
                <x-match.status-badge status="live" />
              </div>
            @endif
          @endforeach
        </div>

        <fieldset class="mx-auto grid max-w-sm grid-cols-2 gap-2">
          <legend class="sr-only">Tampilan pertandingan</legend>
          @foreach(['summary' => 'Ringkasan', 'lineup' => 'Lineup'] as $value => $label)
            <label class="cursor-pointer">
              <input type="radio" class="peer sr-only" name="panel-{{ $match->id }}" value="{{ $value }}" x-model="panel" @checked($loop->first)>
              <span class="flex min-h-11 items-center justify-center rounded-full bg-graphite text-sm font-semibold peer-checked:bg-lime peer-checked:font-bold peer-checked:text-midnight peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-lime">{{ $label }}</span>
            </label>
          @endforeach
        </fieldset>
      </header>

      <section x-show="panel === 'summary'" class="p-4 sm:p-6">
        <h3 class="display mb-5 text-center text-2xl">Laporan pertandingan</h3>
        @if($match->competition->sport->code === 'volleyball')
          <ul class="num mb-4 flex flex-wrap justify-center gap-4 text-sm">
            @foreach($match->sets as $set)
              <li>Set {{ $set->set_number }} · <strong>{{ $set->home_points }} – {{ $set->away_points }}</strong></li>
            @endforeach
          </ul>
        @endif
        <ol class="max-h-96 overflow-y-auto">
          @forelse($match->events as $event)
            @php
              $home = $event->team_competition_id === $match->home_team_competition_id;
              $type = match ($event->event_type) {
                  'goal' => ($event->event_data['own_goal'] ?? false) ? 'Gol bunuh diri' : 'Gol',
                  'yellow_card' => ($event->event_data['second_yellow'] ?? false) ? 'Kartu kuning kedua' : 'Kartu kuning',
                  'red_card' => 'Kartu merah', 'substitution' => 'Pergantian pemain',
                  'point' => 'Poin', 'timeout' => 'Jeda', 'assist' => 'Assist', default => 'Kejadian lain',
              };
            @endphp
            <li wire:key="event-{{ $event->id }}" class="relative grid grid-cols-[1fr_auto_1fr] items-center gap-2 py-3 text-sm before:absolute before:inset-y-0 before:left-1/2 before:border-l before:border-line sm:gap-5">
              <span @class(['num relative col-start-2 row-start-1 min-w-12 rounded-full px-2 py-1 text-center font-bold', 'bg-lime text-midnight' => $event->event_type === 'goal', 'bg-page' => $event->event_type !== 'goal'])>
                @if($event->clock_minute !== null){{ $event->clock_minute }}{{ $event->stoppage_minute ? '+'.$event->stoppage_minute : '' }}′@else{{ $event->occurred_at?->timezone($match->competition->event->timezone ?: 'Asia/Jakarta')->format('H:i') }}@endif
              </span>
              <div @class(['row-start-1 wrap-anywhere', 'col-start-1 text-right' => $home, 'col-start-3' => ! $home])>
                <span class="sr-only">{{ ($home ? $match->homeTeam : $match->awayTeam)?->team?->name }}</span>
                <p class="font-semibold">{{ $event->competitionRoster?->player?->full_name ?? ($home ? $match->homeTeam : $match->awayTeam)?->team?->name }}</p>
                <p class="text-muted">{{ $type }}</p>
                @if($event->relatedRoster?->player)
                  <p class="text-muted">{{ $event->event_type === 'goal' ? 'Assist: ' : '' }}{{ $event->relatedRoster->player->full_name }}</p>
                @endif
              </div>
            </li>
          @empty
            <li class="py-4 text-center text-sm text-muted">Belum ada kejadian tercatat.</li>
          @endforelse
        </ol>
      </section>

      <section x-cloak x-show="panel === 'lineup'" class="p-4 sm:p-6">
        <h3 class="sr-only">Susunan Pemain</h3>
        <fieldset class="grid grid-cols-2 border-b border-line">
          <legend class="sr-only">Pilih tim</legend>
          @foreach($teams as $side => $participant)
            <label class="cursor-pointer">
              <input type="radio" class="peer sr-only" name="side-{{ $match->id }}" value="{{ $side }}" x-model="side" @checked($loop->first)>
              <span class="flex h-full min-h-11 items-center justify-center border-b-2 border-transparent px-2 py-2 text-center text-sm font-semibold wrap-anywhere text-muted peer-checked:border-midnight peer-checked:text-midnight peer-focus-visible:outline-2">{{ $participant?->team?->name ?? 'Belum ditentukan' }}</span>
            </label>
          @endforeach
        </fieldset>
        @foreach($teams as $side => $participant)
          @php($players = $match->lineups->firstWhere('team_competition_id', $participant?->id)?->players)
          <div x-show="side === '{{ $side }}'">
            @forelse($players?->groupBy('is_starter') ?? [] as $starting => $group)
              <h4 class="mt-5 mb-3 font-semibold">{{ $starting ? 'Pemain utama' : 'Cadangan' }}</h4>
              <ul class="space-y-2">
                @foreach($group as $player)
                  <li wire:key="player-{{ $player->id }}" class="on-dark flex items-stretch overflow-hidden rounded-xl bg-graphite text-white">
                    <span class="display num flex w-14 shrink-0 items-center justify-center bg-lime text-2xl text-midnight [clip-path:polygon(0_0,100%_0,84%_100%,0_100%)]">{{ $player->jersey_number_snapshot ?? '–' }}</span>
                    <div class="min-w-0 px-3 py-2 text-sm wrap-anywhere">
                      <p class="font-semibold">{{ $player->full_name_snapshot }} @if($player->is_captain)<span class="ml-1 text-xs text-lime">Kapten</span>@endif</p>
                      <p class="text-xs text-on-dark-muted">{{ $player->position_snapshot }}</p>
                    </div>
                  </li>
                @endforeach
              </ul>
            @empty
              <p class="mt-5 text-center text-sm text-muted">Susunan pemain belum tersedia.</p>
            @endforelse
          </div>
        @endforeach
      </section>
    </article>
  @empty
    <x-ui.empty-state title="Tidak ada pertandingan live" :text="$eventId ? 'Belum ada pertandingan yang sedang berlangsung untuk pilihan ini.' : 'Belum ada pertandingan yang sedang berlangsung.'" />
  @endforelse
  <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted">
    <p class="num">Diperbarui {{ $updatedAt }} · Otomatis setiap 15 detik</p>
    <span wire:loading>Memuat pembaruan…</span>
    <span wire:offline role="alert">Koneksi terputus. Data mungkin belum terbaru.</span>
    <x-ui.button variant="secondary" wire:click="$refresh" wire:loading.attr="disabled">Muat ulang</x-ui.button>
  </div>
</div>
