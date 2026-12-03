<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?php echo e($title); ?> · <?php echo e(config('app.name')); ?></title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>">
    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

    <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="min-h-screen bg-page font-sans text-text-primary lg:grid lg:grid-cols-[16rem_1fr]">
    <a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
    <aside data-admin-nav class="admin-aside bg-midnight text-text-on-dark p-4 lg:p-6">
        <div class="flex items-center justify-between gap-3 lg:block">
            <div class="min-w-0">
                <a href="<?php echo e(route('public.home')); ?>" class="inline-flex min-h-11 items-center gap-2 font-bold tracking-tight text-white hover:text-lime transition-colors">
                    <img src="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>" alt="" class="w-8 h-8 shrink-0" aria-hidden="true">
                    <span class="break-all">BANANUSPORTEVENT</span>
                </a>
                <p class="text-xs text-text-on-dark-muted lg:mt-3 lg:uppercase lg:tracking-widest">
                    Area pengelola<span class="lg:hidden"> · <?php echo e(auth()->user()->name); ?></span>
                </p>
                <p class="hidden text-sm lg:mt-2 lg:block text-white"><?php echo e(auth()->user()->name); ?></p>
            </div>
            <nav aria-label="Pengelola" class="shrink-0 lg:mt-8">
                <button type="button" data-admin-menu-btn class="admin-menu-btn inline-flex min-h-11 items-center rounded-lg border border-white/20 px-4 text-sm font-semibold text-white hover:bg-graphite transition-colors" popovertarget="admin-menu" popovertargetaction="toggle" aria-controls="admin-menu" aria-expanded="false">Menu</button>
                <ul id="admin-menu" data-admin-menu popover="auto" class="admin-menu space-y-1 lg:space-y-2">
                    <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('platform.dashboard.view')): ?>
                    <li><a class="inline-flex min-h-11 items-center text-white hover:text-lime transition-colors" href="<?php echo e(route('internal.dashboard')); ?>">Dashboard</a></li>
                    <?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = \App\Http\Controllers\CoreMasterPageController::LABELS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Support\CoreAccess::allows(auth()->user(), $key, 'view')): ?>
                            <li><a class="inline-flex min-h-11 items-center text-white hover:text-lime transition-colors" href="<?php echo e(route('internal.masters.index', $key)); ?>" <?php if(request()->route('resource') === $key): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a></li>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <li><a class="inline-flex min-h-11 items-center text-white hover:text-lime transition-colors" href="<?php echo e(route('internal.registration-submissions.index')); ?>" <?php if(request()->routeIs('internal.registration-submissions.*')): ?> aria-current="page" <?php endif; ?>>Pendaftaran Tim</a></li>
                    <li><a class="inline-flex min-h-11 items-center text-white hover:text-lime transition-colors" href="<?php echo e(route('internal.competitions.index')); ?>" <?php if(request()->routeIs('internal.competitions.*')): ?> aria-current="page" <?php endif; ?>>Kelola Kompetisi</a></li>
                    <li>
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="inline-flex min-h-11 items-center text-white hover:text-lime transition-colors">Logout</button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>
    <div class="min-w-0">
        <header class="border-b border-border bg-white px-4 py-3 sm:px-8 lg:py-6">
            <p class="text-sm text-text-secondary">Data master · Akses mengikuti izin dan penugasan Anda.</p>
        </header>
        <main id="content" class="p-4 sm:p-8"><?php echo $__env->yieldContent('content'); ?></main>
    </div>
</body>
</html>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/layouts/admin.blade.php ENDPATH**/ ?>