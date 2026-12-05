<div class="flex w-full min-w-0 flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
  @if($events->isNotEmpty())
    <label for="admin-event-switcher" class="label whitespace-nowrap">Konteks event</label>
    <select
      id="admin-event-switcher"
      wire:model.live="selectedEventId"
      class="min-h-11 w-full min-w-0 rounded-xl border border-line bg-white px-3 py-2 text-sm font-medium text-midnight focus:border-midnight sm:w-64"
    >
      <option value="">Semua event</option>
      @foreach($events as $event)
        <option value="{{ $event->id }}">{{ $event->name }}</option>
      @endforeach
    </select>
  @endif
</div>
