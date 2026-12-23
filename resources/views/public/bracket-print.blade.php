<style media="print">
  @page { size: A4 landscape; margin: 9mm; }
  body, #content, #content > div { display: block; background: white; padding: 0; max-width: none; min-height: 0; animation: none; transform: none; }
  body > :not(#content), #content > div > :not(.print-brackets) { display: none; }
  .print-brackets { display: block; color: var(--color-midnight); font-size: 9pt; line-height: 1.15; }
  .print-brackets section + section { break-before: page; }
  .print-brackets header { display: flex; justify-content: space-between; align-items: center; gap: 4mm; padding-left: 3mm; border-left: 1.5mm solid var(--color-lime); margin-bottom: 3mm; font-size: 8pt; }
  .print-brackets h2 { font: 16pt/1.2 var(--font-display); text-transform: uppercase; margin-bottom: 1mm; }
  .print-meta { text-align: right; white-space: nowrap; }
  .print-meta b { display: block; margin-bottom: 1mm; }
  .print-tree { display: flex; gap: 4mm; }
  .print-round { flex: 1; min-width: 0; position: relative; }
  .print-round h3 { font-size: 8pt; font-weight: 800; text-align: center; text-transform: uppercase; letter-spacing: .06em; line-height: 6mm; margin-bottom: 1mm; background: var(--color-page); border-bottom: .4mm solid; }
  .print-round:last-child > h3 { background: var(--color-lime); }
  .print-round ol { display: grid; grid-auto-rows: 1fr; height: 160mm; }
  .print-round li { display: grid; align-items: center; position: relative; }
  .print-round:not(:last-child) li::after { content: ''; position: absolute; left: 100%; width: 2mm; height: 50%; border-right: .3mm solid; color: var(--color-muted); }
  .print-round li:nth-child(odd)::after { top: 50%; border-top: .3mm solid; }
  .print-round li:nth-child(even)::after { bottom: 50%; border-bottom: .3mm solid; }
  .print-round + .print-round li::before { content: ''; position: absolute; right: 100%; width: 2mm; border-top: .3mm solid var(--color-muted); }
  .print-game { display: grid; grid-template-columns: 15mm minmax(0, 1fr); align-items: center; border: .25mm solid var(--color-muted); border-radius: 1.3mm; font-size: 8pt; }
  .print-game small { grid-row: span 2; text-align: center; font-size: 6.3pt; line-height: 1.12; overflow-wrap: anywhere; }
  .print-game small b { display: block; font-weight: 800; }
  .print-game p { display: flex; align-self: stretch; justify-content: space-between; align-items: center; gap: 1mm; padding: .7mm 1mm; border-left: .2mm solid var(--color-line); overflow-wrap: anywhere; }
  .print-round ol:has(li:nth-child(14)) p { font-size: 7pt; line-height: 1.05; padding-block: .2mm; }
  .print-game p + p { border-top: .2mm solid var(--color-line); }
  .print-game span { white-space: nowrap; font-weight: 700; }
  .print-game .font-bold { background: var(--color-page); border-left: .6mm solid var(--color-midnight); }
  .print-brackets header, .print-round h3, .print-game { print-color-adjust: exact; }
  .print-round aside { position: absolute; top: 75%; width: 100%; }
</style>
<div class="print-brackets num hidden">
  @foreach($brackets as $bracket)
    @php
      $rounds = $bracket['rounds'];
      $pages = [];
      foreach ($rounds->chunk(5) as $block) {
          $parts = (int) ceil($block->first()['matches']->count() / 16);
          for ($part = 0; $part < $parts; $part++) {
              $pages[] = $block->values()->map(function ($round, $index) use ($part) {
                  $limit = 16 >> $index;
                  $round['matches'] = $round['matches']->slice($part * $limit, $limit);
                  return $round;
              });
          }
      }
    @endphp
    @foreach($pages as $page)
      @php($lastPage = $loop->last)
      <section>
        <header>
          <div>
            <h2>{{ $bracket['competition']->name }}</h2>
            {{ $bracket['competition']->event->name }} · {{ $bracket['competition']->sport->name }} · {{ $bracket['stage']?->name }}
          </div>
          @if($bracket['champion'])<strong>Juara: {{ $bracket['champion'] }}</strong>@endif
          <div class="print-meta" x-data>
            <b>Bagan {{ $loop->iteration }} / {{ $loop->count }} · Zona waktu: {{ $bracket['timezone_suffix'] }}</b>
            Dicetak <time data-zone="{{ $bracket['timezone'] }}"
              x-on:beforeprint.window="$el.textContent = new Date().toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: $el.dataset.zone })">{{ now($bracket['timezone'])->locale('id')->translatedFormat('j M Y, H.i') }}</time>
          </div>
        </header>
        <div class="print-tree">
          @foreach($page as $round)
            <div class="print-round">
              <h3>{{ $round['name'] }}</h3>
              <ol>
                @foreach($round['matches'] as $match)
                  <li>@include('public.bracket-print-game', ['placement' => false])</li>
                @endforeach
              </ol>
              @if($lastPage && $loop->last && $bracket['third_place_match'])
                <aside>
                  <h3>Perebutan Juara 3</h3>
                  @include('public.bracket-print-game', ['match' => $bracket['third_place_match'], 'placement' => true])
                </aside>
              @endif
            </div>
          @endforeach
        </div>
      </section>
    @endforeach
  @endforeach
</div>
