@props(['variant' => 'default'])

@php
$variantClasses = [
    'default' => 'inline-flex items-center gap-1.5 rounded-md border border-border bg-page px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-text-primary',
    'success' => 'inline-flex items-center gap-1.5 rounded-md border border-status-success/20 bg-status-success/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-status-success',
    'warning' => 'inline-flex items-center gap-1.5 rounded-md border border-destructive/20 bg-destructive/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-destructive',
    'lime' => 'inline-flex items-center gap-1.5 rounded-md border border-lime bg-lime/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-midnight',
];
@endphp

<span {{ $attributes->merge(['class' => $variantClasses[$variant] ?? $variantClasses['default']]) }}>
    {{ $slot }}
</span>
