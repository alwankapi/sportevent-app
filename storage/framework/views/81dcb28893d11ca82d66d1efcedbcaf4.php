<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['type' => 'button']));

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

foreach (array_filter((['type' => 'button']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<button 
    type="<?php echo e($type); ?>" 
    <?php echo e($attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg border-2 border-border bg-white px-6 py-3 text-sm font-semibold text-text-primary hover:border-midnight hover:bg-page focus:outline-none focus:ring-2 focus:ring-midnight focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-colors'])); ?>

>
    <?php echo e($slot); ?>

</button>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/forms/secondary-button.blade.php ENDPATH**/ ?>