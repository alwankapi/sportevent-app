<div class="flex items-center gap-2">
  @if($events->isNotEmpty())
    <label for="admin-event-switcher" class="label whitespace-nowrap">Konteks event</label>
    <select
      id="admin-event-switcher"
      wire:model.live="selectedEventId"
      class="min-h-11 rounded-xl border border-line bg-white px-3 py-2 text-sm font-medium text-midnight focus:border-midnight"
    >
      <option value="">Semua event</option>
      @foreach($events as $event)
        <option value="{{ $event->id }}">{{ $event->name }}</option>
      @endforeach
    </select>
  @endif
</div>
