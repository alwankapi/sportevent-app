<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($title); ?> | <?php echo e(config('app.name')); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>">
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="min-h-screen bg-page font-sans text-text-primary flex flex-col">
    <a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
    
    <?php if (isset($component)) { $__componentOriginal2b2fa89733a3eedb766c53b04535a8e7 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2b2fa89733a3eedb766c53b04535a8e7 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navigation.public-header','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navigation.public-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2b2fa89733a3eedb766c53b04535a8e7)): ?>
<?php $attributes = $__attributesOriginal2b2fa89733a3eedb766c53b04535a8e7; ?>
<?php unset($__attributesOriginal2b2fa89733a3eedb766c53b04535a8e7); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2b2fa89733a3eedb766c53b04535a8e7)): ?>
<?php $component = $__componentOriginal2b2fa89733a3eedb766c53b04535a8e7; ?>
<?php unset($__componentOriginal2b2fa89733a3eedb766c53b04535a8e7); ?>
<?php endif; ?>
    
    <main id="content" class="mx-auto w-full max-w-7xl flex-1 px-4 py-12 sm:px-8 sm:py-16">
        <?php echo $__env->yieldContent('content'); ?>
    </main>
    
    <?php if (isset($component)) { $__componentOriginal8ea4c9bf75a6e9872f0209ac7a3615b2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8ea4c9bf75a6e9872f0209ac7a3615b2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.navigation.public-footer','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('navigation.public-footer'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8ea4c9bf75a6e9872f0209ac7a3615b2)): ?>
<?php $attributes = $__attributesOriginal8ea4c9bf75a6e9872f0209ac7a3615b2; ?>
<?php unset($__attributesOriginal8ea4c9bf75a6e9872f0209ac7a3615b2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8ea4c9bf75a6e9872f0209ac7a3615b2)): ?>
<?php $component = $__componentOriginal8ea4c9bf75a6e9872f0209ac7a3615b2; ?>
<?php unset($__componentOriginal8ea4c9bf75a6e9872f0209ac7a3615b2); ?>
<?php endif; ?>
</body>
</html>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/layouts/public.blade.php ENDPATH**/ ?>