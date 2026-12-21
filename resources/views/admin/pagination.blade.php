@if($paginator->hasPages())
  <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2 text-sm">
    <span class="num mr-auto text-muted">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }}</span>
    @if($previous = $paginator->previousPageUrl())
      <x-ui.button variant="secondary" :href="$previous" wire:navigate rel="prev">Sebelumnya</x-ui.button>
    @endif
    @foreach($elements as $element)
      @if(is_string($element))
        <span aria-hidden="true">{{ $element }}</span>
      @else
        @foreach($element as $page => $url)
          @if($page === $paginator->currentPage())
            <span aria-current="page" class="num px-3 font-semibold">{{ $page }}</span>
          @else
            <x-ui.button variant="secondary" :href="$url" wire:navigate aria-label="Halaman {{ $page }}">{{ $page }}</x-ui.button>
          @endif
        @endforeach
      @endif
    @endforeach
    @if($next = $paginator->nextPageUrl())
      <x-ui.button variant="secondary" :href="$next" wire:navigate rel="next">Berikutnya</x-ui.button>
    @endif
  </nav>
@endif
