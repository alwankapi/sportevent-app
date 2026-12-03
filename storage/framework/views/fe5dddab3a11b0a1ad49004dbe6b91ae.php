<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['event']));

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

foreach (array_filter((['event']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<a href="<?php echo e($event['url']); ?>" <?php echo e($attributes->class('relative block h-[360px] w-[268px] shrink-0 snap-start overflow-hidden rounded-[22px] bg-graphite')); ?>>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(! empty($event['poster'])): ?><img src="<?php echo e($event['poster']); ?>" alt="Poster <?php echo e($event['name']); ?>" class="absolute inset-0 size-full object-cover"><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <span class="absolute right-3.5 top-3.5 rounded-full bg-lime px-3 py-1 text-xs font-semibold text-midnight"><?php echo e($event['sport']); ?></span>
  <div class="absolute inset-x-0 bottom-0 bg-midnight/90 p-5 text-white">
    <p class="text-xl font-semibold"><?php echo e($event['name']); ?></p>
    <p class="mt-1 text-[13px] text-on-dark-muted"><?php echo e($event['meta']); ?></p>
  </div>
</a>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/event/card.blade.php ENDPATH**/ ?>