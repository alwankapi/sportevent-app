<header class="sticky top-0 z-50 border-b border-border bg-midnight shadow-md" x-data="{ mobileMenuOpen: false }">
    <div class="mx-auto max-w-7xl px-4 py-4 sm:px-8 flex flex-wrap items-center justify-between gap-6">
        <a href="<?php echo e(route('public.home')); ?>" class="group flex items-center gap-2 font-sans text-xl font-bold tracking-tight text-white hover:text-lime transition-colors">
            <img src="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>?v=2" alt="" class="w-12 h-12 shrink-0" aria-hidden="true">
            <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
        </a>
        
        <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-6">
            <a href="<?php echo e(route('public.home')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.home')): ?> aria-current="page" <?php endif; ?>>Beranda</a>
            <a href="<?php echo e(route('public.event')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.event*')): ?> aria-current="page" <?php endif; ?>>Event</a>
            <a href="<?php echo e(route('public.pertandingan')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.pertandingan*', 'public.matches.show')): ?> aria-current="page" <?php endif; ?>>Pertandingan</a>
            <a href="<?php echo e(route('public.live')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.live*')): ?> aria-current="page" <?php endif; ?>>Live</a>
            <a href="<?php echo e(route('public.klasemen')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.klasemen*')): ?> aria-current="page" <?php endif; ?>>Klasemen</a>
            <a href="<?php echo e(route('public.bracket')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.bracket*')): ?> aria-current="page" <?php endif; ?>>Bracket</a>
            <a href="<?php echo e(route('public.statistik')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.statistik*')): ?> aria-current="page" <?php endif; ?>>Statistik</a>
            <a href="<?php echo e(route('public.tentang')); ?>" class="text-sm font-medium text-white hover:text-lime transition-colors" <?php if(request()->routeIs('public.tentang*')): ?> aria-current="page" <?php endif; ?>>Tentang</a>
        </nav>
        
        <button type="button" class="md:hidden inline-flex h-10 w-10 items-center justify-center rounded-lg border border-white/20 text-white hover:bg-graphite transition-colors" aria-label="Menu" aria-controls="public-mobile-navigation" x-bind:aria-expanded="mobileMenuOpen" x-on:click="mobileMenuOpen = !mobileMenuOpen">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>

        <nav id="public-mobile-navigation" aria-label="Navigasi utama mobile" x-show="mobileMenuOpen" x-cloak x-on:keydown.escape.window="mobileMenuOpen = false" class="order-last w-full border-t border-white/10 pt-3 md:hidden">
            <div class="grid gap-1">
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [['Beranda', 'public.home'], ['Event', 'public.event'], ['Pertandingan', 'public.pertandingan'], ['Live', 'public.live'], ['Klasemen', 'public.klasemen'], ['Bracket', 'public.bracket'], ['Statistik', 'public.statistik'], ['Tentang', 'public.tentang']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $route]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has($route)): ?>
                        <a href="<?php echo e(route($route)); ?>" x-on:click="mobileMenuOpen = false" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-lg px-4 py-3 text-sm font-medium text-white', 'bg-graphite text-lime' => request()->routeIs($route.'*'), 'hover:bg-graphite' => !request()->routeIs($route.'*')]); ?>" <?php if(request()->routeIs($route.'*')): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/navigation/public-header.blade.php ENDPATH**/ ?>