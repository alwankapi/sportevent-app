<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['status' => 'scheduled']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['status' => 'scheduled']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
$statusConfig = [
    'live' => ['label' => 'LIVE', 'class' => 'bg-midnight text-lime border-midnight'],
    'scheduled' => ['label' => 'Terjadwal', 'class' => 'bg-page text-text-primary border-border'],
    'finished' => ['label' => 'Selesai', 'class' => 'bg-status-success/10 text-status-success border-status-success/20'],
    'postponed' => ['label' => 'Ditunda', 'class' => 'bg-page text-text-secondary border-border'],
    'cancelled' => ['label' => 'Dibatalkan', 'class' => 'bg-destructive/10 text-destructive border-destructive/20'],
];

$config = $statusConfig[$status] ?? $statusConfig['scheduled'];
?>

<span <?php echo e($attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold uppercase tracking-wide ' . $config['class']])); ?>>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($status === 'live'): ?>
    <span class="relative flex h-2 w-2">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-lime opacity-75"></span>
        <span class="relative inline-flex rounded-full h-2 w-2 bg-lime"></span>
    </span>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php echo e($config['label']); ?>

</span>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/data-display/match-status-badge.blade.php ENDPATH**/ ?>