@props(['status' => 'scheduled'])

@php
$statusConfig = [
    'live' => ['label' => 'LIVE', 'class' => 'bg-live text-white border-live'],
    'scheduled' => ['label' => 'Terjadwal', 'class' => 'bg-page text-midnight border-line'],
    'finished' => ['label' => 'Selesai', 'class' => 'bg-success/10 text-success border-success/20'],
    'postponed' => ['label' => 'Ditunda', 'class' => 'bg-page text-muted border-line'],
    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-danger/10 text-danger border-danger/20'],
];

$config = $statusConfig[$status] ?? $statusConfig['scheduled'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ' . $config['class']]) }}>
    @if($status === 'live')
    <span class="relative flex h-2 w-2" aria-hidden="true">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
        <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
    </span>
    @endif
    {{ $config['label'] }}
</span>
