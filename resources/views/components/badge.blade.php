@props(['variant' => 'default'])

@php
$variantClasses = [
    'default' => 'inline-flex items-center gap-1.5 rounded-md border border-line bg-page px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-midnight',
    'success' => 'inline-flex items-center gap-1.5 rounded-full border border-success/20 bg-success/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-success',
    'warning' => 'inline-flex items-center gap-1.5 rounded-full border border-danger/20 bg-danger/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-danger',
    'lime' => 'inline-flex items-center gap-1.5 rounded-md border border-lime bg-lime/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-midnight',
];
@endphp

<span {{ $attributes->merge(['class' => $variantClasses[$variant] ?? $variantClasses['default']]) }}>
    {{ $slot }}
</span>
