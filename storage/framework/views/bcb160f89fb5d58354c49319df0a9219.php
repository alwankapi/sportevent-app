<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['match']));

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

foreach (array_filter((['match']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<a href="<?php echo e($match['url']); ?>" <?php echo e($attributes->class('on-dark block rounded-[22px] bg-graphite p-6 text-white')); ?>>
  <div class="flex items-center justify-between">
    <div class="text-center"><?php if (isset($component)) { $__componentOriginalec012892170c5acabdd8daf7e7b34d50 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec012892170c5acabdd8daf7e7b34d50 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.team-logo','data' => ['team' => $match['home']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.team-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['team' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($match['home'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalec012892170c5acabdd8daf7e7b34d50)): ?>
<?php $attributes = $__attributesOriginalec012892170c5acabdd8daf7e7b34d50; ?>
<?php unset($__attributesOriginalec012892170c5acabdd8daf7e7b34d50); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalec012892170c5acabdd8daf7e7b34d50)): ?>
<?php $component = $__componentOriginalec012892170c5acabdd8daf7e7b34d50; ?>
<?php unset($__componentOriginalec012892170c5acabdd8daf7e7b34d50); ?>
<?php endif; ?><b class="mt-2 block text-sm"><?php echo e($match['home']['name']); ?></b></div>
    <span class="flex size-10 items-center justify-center rounded-full bg-lime text-[13px] font-bold text-midnight">VS</span>
    <div class="text-center"><?php if (isset($component)) { $__componentOriginalec012892170c5acabdd8daf7e7b34d50 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec012892170c5acabdd8daf7e7b34d50 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.team-logo','data' => ['team' => $match['away']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.team-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['team' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($match['away'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalec012892170c5acabdd8daf7e7b34d50)): ?>
<?php $attributes = $__attributesOriginalec012892170c5acabdd8daf7e7b34d50; ?>
<?php unset($__attributesOriginalec012892170c5acabdd8daf7e7b34d50); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalec012892170c5acabdd8daf7e7b34d50)): ?>
<?php $component = $__componentOriginalec012892170c5acabdd8daf7e7b34d50; ?>
<?php unset($__componentOriginalec012892170c5acabdd8daf7e7b34d50); ?>
<?php endif; ?><b class="mt-2 block text-sm"><?php echo e($match['away']['name']); ?></b></div>
  </div>
  <div class="num mt-5 flex justify-between text-sm text-on-dark-muted"><span><?php echo e($match['date']); ?></span><span><?php echo e($match['time']); ?></span></div>
  <p class="mt-3 text-sm font-semibold text-lime">Lihat detail →</p>
</a>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/match/fixture-card.blade.php ENDPATH**/ ?>