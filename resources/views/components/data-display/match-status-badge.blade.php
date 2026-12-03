@props(['status' => 'scheduled'])

@php
$statusConfig = [
    'live' => ['label' => 'LIVE', 'class' => 'bg-midnight text-lime border-midnight'],
    'scheduled' => ['label' => 'Terjadwal', 'class' => 'bg-page text-text-primary border-border'],
    'finished' => ['label' => 'Selesai', 'class' => 'bg-status-success/10 text-status-success border-status-success/20'],
    'postponed' => ['label' => 'Ditunda', 'class' => 'bg-page text-text-secondary border-border'],
    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-destructive/10 text-destructive border-destructive/20'],
];

$config = $statusConfig[$status] ?? $statusConfig['scheduled'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ' . $config['class']]) }}>
    @if($status === 'live')
    <span class="relative flex h-2 w-2">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-lime opacity-75"></span>
        <span class="relative inline-flex rounded-full h-2 w-2 bg-lime"></span>
    </span>
    @endif
    {{ $config['label'] }}
</span>
