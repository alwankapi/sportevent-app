<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label', 'value', 'highlight' => false]));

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

foreach (array_filter((['label', 'value', 'highlight' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div <?php echo e($attributes->class(['rounded-card p-5', 'bg-lime' => $highlight, 'bg-white' => ! $highlight])); ?>>
  <p class="label <?php echo e($highlight ? '!text-midnight' : ''); ?>"><?php echo e($label); ?></p>
  <p class="display num mt-2 text-6xl"><?php echo e($value); ?></p>
</div>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/ui/stat-card.blade.php ENDPATH**/ ?>