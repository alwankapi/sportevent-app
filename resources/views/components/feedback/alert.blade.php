@props(['type' => 'info', 'dismissible' => false])

@php
$typeClasses = [
    'success' => 'border-success/20 bg-success/10 text-success',
    'error' => 'border-danger/20 bg-danger/10 text-danger',
    'warning' => 'border-lime/30 bg-lime/10 text-midnight',
    'info' => 'border-line bg-page text-midnight',
];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-lg border p-4 ' . ($typeClasses[$type] ?? $typeClasses['info'])]) }} role="alert">
    <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
            {{ $slot }}
        </div>
        
        @if($dismissible)
        <button type="button" class="shrink-0 opacity-70 hover:opacity-100 transition-opacity" aria-label="Tutup">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        @endif
    </div>
</div>
