<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['type' => 'info', 'dismissible' => false]));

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

foreach (array_filter((['type' => 'info', 'dismissible' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
$typeClasses = [
    'success' => 'border-status-success/20 bg-status-success/10 text-status-success',
    'error' => 'border-destructive/20 bg-destructive/10 text-destructive',
    'warning' => 'border-lime/30 bg-lime/10 text-midnight',
    'info' => 'border-border bg-page text-text-primary',
];
?>

<div <?php echo e($attributes->merge(['class' => 'rounded-lg border p-4 ' . ($typeClasses[$type] ?? $typeClasses['info'])])); ?> role="alert">
    <div class="flex items-start gap-3">
        <div class="flex-1 min-w-0">
            <?php echo e($slot); ?>

        </div>
        
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dismissible): ?>
        <button type="button" class="shrink-0 opacity-70 hover:opacity-100 transition-opacity" aria-label="Tutup">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
</div>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/feedback/alert.blade.php ENDPATH**/ ?>