<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['id', 'name', 'hasHint' => false]));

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

foreach (array_filter((['id', 'name', 'hasHint' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
  $describedBy = trim(($hasHint ? $id.'-hint ' : '').($errors->has($name) ? $id.'-error' : ''));
?>
<input id="<?php echo e($id); ?>" name="<?php echo e($name); ?>"
       aria-invalid="<?php echo e($errors->has($name) ? 'true' : 'false'); ?>"
       <?php if($describedBy !== ''): ?> aria-describedby="<?php echo e($describedBy); ?>" <?php endif; ?>
       <?php echo e($attributes->class('min-h-12 w-full rounded-xl border border-line bg-white px-4 text-base text-midnight placeholder:text-text-secondary/70 aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger/5')); ?>>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/form/input.blade.php ENDPATH**/ ?>