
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
<article <?php echo e($attributes->class('on-dark rounded-[28px] bg-midnight p-8 text-white')); ?>>
  <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-6 text-center">
    <div><?php if (isset($component)) { $__componentOriginalec012892170c5acabdd8daf7e7b34d50 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec012892170c5acabdd8daf7e7b34d50 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.team-logo','data' => ['team' => $match['home'],'size' => 88]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.team-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['team' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($match['home']),'size' => 88]); ?>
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
<?php endif; ?><b class="mt-3 block"><?php echo e($match['home']['name']); ?></b></div>
    <div>
      <?php if (isset($component)) { $__componentOriginal625a01a6149d707e899275596c6ce592 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal625a01a6149d707e899275596c6ce592 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.status-badge','data' => ['status' => $match['status']]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($match['status'])]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal625a01a6149d707e899275596c6ce592)): ?>
<?php $attributes = $__attributesOriginal625a01a6149d707e899275596c6ce592; ?>
<?php unset($__attributesOriginal625a01a6149d707e899275596c6ce592); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal625a01a6149d707e899275596c6ce592)): ?>
<?php $component = $__componentOriginal625a01a6149d707e899275596c6ce592; ?>
<?php unset($__componentOriginal625a01a6149d707e899275596c6ce592); ?>
<?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($match['score'])): ?>
        <p class="display num my-3 text-7xl sm:text-8xl"><?php echo e($match['score'][0]); ?> – <?php echo e($match['score'][1]); ?></p>
      <?php else: ?>
        <p class="display my-4 text-5xl text-lime">VS</p>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <p class="text-sm text-on-dark-muted"><?php echo e($match['meta']); ?></p>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($match['updated_at'])): ?><p class="mt-1 text-xs text-on-dark-muted">Diperbarui <?php echo e($match['updated_at']); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['class' => 'mt-4','href' => ''.e($match['url']).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'mt-4','href' => ''.e($match['url']).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Lihat pertandingan <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $attributes = $__attributesOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__attributesOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $component = $__componentOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__componentOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
    </div>
    <div><?php if (isset($component)) { $__componentOriginalec012892170c5acabdd8daf7e7b34d50 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec012892170c5acabdd8daf7e7b34d50 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.team-logo','data' => ['team' => $match['away'],'size' => 88]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.team-logo'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['team' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($match['away']),'size' => 88]); ?>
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
<?php endif; ?><b class="mt-3 block"><?php echo e($match['away']['name']); ?></b></div>
  </div>
</article>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/match/card.blade.php ENDPATH**/ ?>