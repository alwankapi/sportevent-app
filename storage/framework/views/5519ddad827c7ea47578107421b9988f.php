<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['variant' => 'default']));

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

foreach (array_filter((['variant' => 'default']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
$variantClasses = [
    'default' => 'inline-flex items-center gap-1.5 rounded-md border border-border bg-page px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-text-primary',
    'success' => 'inline-flex items-center gap-1.5 rounded-md border border-status-success/20 bg-status-success/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-status-success',
    'warning' => 'inline-flex items-center gap-1.5 rounded-md border border-destructive/20 bg-destructive/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-destructive',
    'lime' => 'inline-flex items-center gap-1.5 rounded-md border border-lime bg-lime/10 px-2.5 py-1 text-xs font-semibold uppercase tracking-wide text-midnight',
];
?>

<span <?php echo e($attributes->merge(['class' => $variantClasses[$variant] ?? $variantClasses['default']])); ?>>
    <?php echo e($slot); ?>

</span>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/badge.blade.php ENDPATH**/ ?>