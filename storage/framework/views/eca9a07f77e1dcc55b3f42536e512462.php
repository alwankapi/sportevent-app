<?php $__env->startSection('content'); ?>
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-text-secondary"><a href="<?php echo e(route('public.home')); ?>" class="text-primary hover:text-accent transition-colors duration-200">Beranda</a> <span class="text-border">/ <?php echo e($title); ?></span></nav>
<h1 id="content" tabindex="-1" class="mb-10 font-heading text-5xl font-bold text-primary">Pertandingan</h1>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($matches->isEmpty()): ?>
<?php if (isset($component)) { $__componentOriginal074a021b9d42f490272b5eefda63257c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal074a021b9d42f490272b5eefda63257c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.empty-state','data' => ['heading' => 'Belum ada jadwal','description' => 'Jadwal pertandingan resmi akan tampil setelah kompetisi dipublikasi.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['heading' => 'Belum ada jadwal','description' => 'Jadwal pertandingan resmi akan tampil setelah kompetisi dipublikasi.']); ?>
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
<?php else: ?>
<div class="overflow-x-auto rounded-xl border border-border bg-surface shadow-md">
<table class="w-full min-w-[680px] text-left">
<thead class="border-b border-border bg-muted"><tr><th class="p-4 font-semibold text-primary">Waktu</th><th class="p-4 font-semibold text-primary">Pertandingan</th><th class="p-4 font-semibold text-primary">Cabang</th><th class="p-4 font-semibold text-primary">Hasil</th><th class="p-4 font-semibold text-primary">Status</th></tr></thead>
<tbody><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $matches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $match): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><tr class="border-b border-border last:border-0 hover:bg-muted/50 transition-colors duration-200"><td class="p-4 align-top text-sm"><?php echo e($match->starts_at?->format('d/m/Y H:i') ?: 'Belum dijadwalkan'); ?></td><td class="p-4 font-semibold"><a class="text-primary hover:text-accent transition-colors duration-200" href="<?php echo e(route('public.matches.show', $match)); ?>"><?php echo e($match->homeTeam?->team?->name ?: 'TBD'); ?> <span class="text-text-secondary">vs</span> <?php echo e($match->awayTeam?->team?->name ?: 'TBD'); ?></a></td><td class="p-4"><?php echo e($match->competition->sport->name); ?></td><td class="p-4 tabular-nums font-bold text-primary"><?php echo e($match->is_result_confirmed ? $match->home_score.' — '.$match->away_score : '—'); ?></td><td class="p-4 text-sm"><?php echo e($match->is_result_confirmed ? 'Final' : ucfirst($match->status)); ?></td></tr><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></tbody>
</table>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/public/matches.blade.php ENDPATH**/ ?>