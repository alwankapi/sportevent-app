@props(['target', 'label' => 'password'])

<button type="button" hidden data-password-toggle aria-controls="{{ $target }}" aria-pressed="false"
    class="group absolute right-1 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full text-muted hover:bg-line-subtle">
    <svg aria-hidden="true" class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/><path d="M21 3 3 21" pathLength="1" stroke-dasharray="1" class="[stroke-dashoffset:0] transition-[stroke-dashoffset] duration-200 ease-in-out group-aria-pressed:[stroke-dashoffset:1] motion-reduce:transition-none"/></svg>
    <span class="sr-only group-aria-pressed:hidden">Tampilkan {{ $label }}</span>
    <span class="sr-only hidden group-aria-pressed:block">Sembunyikan {{ $label }}</span>
</button>
