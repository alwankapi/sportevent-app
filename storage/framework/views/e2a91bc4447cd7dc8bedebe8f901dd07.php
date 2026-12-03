<?php $__env->startSection('content'); ?>
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted">
  <a href="<?php echo e(route('public.home')); ?>" wire:navigate class="text-midnight hover:underline">Beranda</a>
  <span class="mx-2 text-line">/</span>
  <span class="text-midnight"><?php echo e($title); ?></span>
</nav>
<h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Pertandingan Live</h1>
<?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('public.live-matches', []);

$__keyOuter = $__key ?? null;

$__key = null;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-25905845-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/public/live.blade.php ENDPATH**/ ?>