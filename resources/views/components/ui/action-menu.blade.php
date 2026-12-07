@props(['id', 'label' => 'Aksi'])

<div x-data>
  <button x-ref="trigger" type="button" popovertarget="{{ $id }}" aria-controls="{{ $id }}" aria-expanded="false" aria-label="{{ $label }}" title="{{ $label }}" class="inline-flex size-11 items-center justify-center rounded-full border border-line bg-white text-midnight transition-colors hover:bg-page">
    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="12" cy="5" r="1" />
      <circle cx="12" cy="12" r="1" />
      <circle cx="12" cy="19" r="1" />
    </svg>
  </button>
  <div id="{{ $id }}" popover="auto" aria-label="{{ $label }}"
    x-on:toggle="
      $refs.trigger.setAttribute('aria-expanded', $event.newState === 'open' ? 'true' : 'false');
      if ($event.newState === 'open') {
        const rect = $refs.trigger.getBoundingClientRect();
        $el.style.left = Math.max(8, Math.min(rect.right - $el.offsetWidth, window.innerWidth - $el.offsetWidth - 8)) + 'px';
        $el.style.top = Math.max(8, Math.min(rect.bottom + 4, window.innerHeight - $el.offsetHeight - 8)) + 'px';
      }
    "
    class="fixed inset-auto m-0 max-h-[calc(100dvh-1rem)] w-64 max-w-[calc(100vw-1rem)] space-y-1 overflow-y-auto rounded-xl border border-line bg-white p-2 text-sm text-midnight shadow-md [&_a]:flex [&_a]:min-h-11 [&_a]:w-full [&_a]:items-center [&_a]:gap-3 [&_a]:rounded-full [&_a]:px-4 [&_a]:text-left [&_a]:text-sm [&_a]:font-medium [&_a]:text-midnight [&_a]:no-underline [&_a]:transition-colors [&_a:hover]:bg-page [&_button]:w-full [&_summary]:flex [&_summary]:min-h-11 [&_summary]:w-full [&_summary]:list-none [&_summary]:items-center [&_summary]:gap-3 [&_summary]:rounded-full [&_summary]:px-4 [&_summary::-webkit-details-marker]:hidden">
    {{ $slot }}
  </div>
</div>
