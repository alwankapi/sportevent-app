<?php $__env->startSection('content'); ?>
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted"><a href="<?php echo e(route('public.home')); ?>" class="text-midnight hover:underline">Beranda</a> <span>/ <?php echo e($title); ?></span></nav>
<h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Pertandingan Live</h1>
<div data-live-poll="<?php echo e(route('public.live.poll')); ?>" aria-live="polite">
    <p data-live-status class="mb-6 text-sm text-muted">Memuat skor live…</p>
    <div data-live-matches class="grid gap-4 md:grid-cols-2">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $matches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $match): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <article class="rounded-card border border-line bg-white p-6">
                <?php if (isset($component)) { $__componentOriginal625a01a6149d707e899275596c6ce592 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal625a01a6149d707e899275596c6ce592 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.match.status-badge','data' => ['status' => 'live']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('match.status-badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => 'live']); ?>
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
                <p class="mt-4 text-lg font-semibold text-midnight">
                    <?php echo e($match->homeTeam?->team?->name); ?>

                    <span class="display num mx-2 text-2xl text-midnight"><?php echo e($match->home_score ?? 0); ?> — <?php echo e($match->away_score ?? 0); ?></span>
                    <?php echo e($match->awayTeam?->team?->name); ?>

                </p>
                <p class="mt-2 text-sm text-muted"><?php echo e($match->competition->event->name); ?> · <?php echo e($match->venue?->venue?->name ?: 'Venue belum ditetapkan'); ?></p>
            </article>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($matches->isEmpty()): ?>
        <?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['heading' => 'Tidak ada pertandingan live','description' => 'Tidak ada skor atau status live yang ditampilkan saat ini.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['heading' => 'Tidak ada pertandingan live','description' => 'Tidak ada skor atau status live yang ditampilkan saat ini.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $attributes = $__attributesOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__attributesOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal074a021b9d42f490272b5eefda63257c)): ?>
<?php $component = $__componentOriginal074a021b9d42f490272b5eefda63257c; ?>
<?php unset($__componentOriginal074a021b9d42f490272b5eefda63257c); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/public/live.blade.php ENDPATH**/ ?>