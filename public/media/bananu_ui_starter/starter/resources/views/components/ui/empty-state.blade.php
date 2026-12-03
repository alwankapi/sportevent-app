@props(['title', 'text' => null])
<div {{ $attributes->class('rounded-card bg-white p-10 text-center') }}>
  <p class="text-lg font-semibold">{{ $title }}</p>
  @if ($text)<p class="mt-1 text-sm text-muted">{{ $text }}</p>@endif
  @if (! $slot->isEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>
