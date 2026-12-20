@if($filter->eventGroups->isNotEmpty())
  @php
    $overview = request()->routeIs('public.pertandingan', 'public.live');
    $selectClass = 'min-h-12 w-full rounded-xl border border-line bg-white px-4 text-base text-midnight';
  @endphp
  <div class="mb-8" x-data="{ loading: false }" x-on:submit="loading = true" x-on:pageshow.window="loading = false">
    <div class="grid gap-4 sm:grid-cols-2">
      <form method="get" action="{{ url()->current() }}">
        <x-form.field id="public-event" name="event" label="Event">
          <select id="public-event" name="event" class="{{ $selectClass }}" aria-describedby="filter-help" x-on:change="$el.form.requestSubmit()">
            @if($filter->eventGroups->sum->count() > 1)
              <option value="">{{ $overview ? 'Semua event' : 'Pilih event' }}</option>
            @endif
            @foreach($filter->eventGroups as $period => $events)
              <optgroup label="{{ $period }}">
                @foreach($events as $event)
                  <option value="{{ $event->id }}" @selected($filter->event?->is($event))>{{ $event->name }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
        </x-form.field>
        <noscript><x-ui.button type="submit" class="mt-2">Pilih event</x-ui.button></noscript>
      </form>
      <form method="get" action="{{ url()->current() }}">
        <input type="hidden" name="event" value="{{ $filter->event?->id }}">
        <x-form.field id="public-competition" name="competition" label="Kompetisi">
          <select id="public-competition" name="competition" class="{{ $selectClass }}" aria-describedby="filter-help" @disabled(! $filter->event) x-on:change="$el.form.requestSubmit()">
            @if(! $filter->event)
              <option value="">Pilih event terlebih dahulu</option>
            @else
              @if($filter->event->competitions->count() > 1)
                <option value="">{{ $overview ? 'Semua kompetisi' : 'Pilih kompetisi' }}</option>
              @endif
              @foreach($filter->event->competitions as $competition)
                <option value="{{ $competition->id }}" @selected($filter->competition?->is($competition))>{{ $competition->name }}</option>
              @endforeach
            @endif
          </select>
        </x-form.field>
        @if($filter->event)
          <noscript><x-ui.button type="submit" class="mt-2">Pilih kompetisi</x-ui.button></noscript>
        @endif
      </form>
    </div>
    <p id="filter-help" class="mt-2 text-sm text-muted" role="status">
      <span x-show="!loading">Halaman dimuat ulang saat pilihan berubah. Pilihan tetap berlaku di keempat menu.</span>
      <span x-cloak x-show="loading">Memuat pilihan…</span>
    </p>
  </div>
@endif
