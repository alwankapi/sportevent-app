@props(['type' => 'info', 'dismissible' => false])

@php
$typeClasses = [
    'success' => 'border-status-success/20 bg-status-success/10 text-status-success',
    'error' => 'border-destructive/20 bg-destructive/10 text-destructive',
    'warning' => 'border-lime/30 bg-lime/10 text-midnight',
    'info' => 'border-border bg-page text-text-primary',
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
