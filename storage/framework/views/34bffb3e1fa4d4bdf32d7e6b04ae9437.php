<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($title ?? config('app.name')); ?> | <?php echo e(config('app.name')); ?></title>
  <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>">
  <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

  <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

  <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="min-h-screen bg-page font-sans text-midnight flex flex-col">
<a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
<?php
  $nav = [
    ['Beranda', 'public.home', ['public.home']],
    ['Event', 'public.event', ['public.event*']],
    ['Pertandingan', 'public.pertandingan', ['public.pertandingan*', 'public.matches.show']],
    ['Live', 'public.live', ['public.live*']],
    ['Klasemen', 'public.klasemen', ['public.klasemen*']],
    ['Bracket', 'public.bracket', ['public.bracket*']],
    ['Statistik', 'public.statistik', ['public.statistik*']],
    ['Tentang', 'public.tentang', ['public.tentang*']],
  ];
?>
<header class="on-dark bg-midnight text-white" x-data="{ mobileMenuOpen: false }">
  <div class="mx-auto flex max-w-300 items-center justify-between gap-4 px-5 py-5">
    <a href="<?php echo e(route('public.home')); ?>" wire:navigate class="flex shrink-0 items-center gap-2 text-[17px] font-bold whitespace-nowrap transition hover:text-lime" <?php if(request()->routeIs('public.home')): ?> aria-current="page" <?php endif; ?>>
      <img src="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>?v=2" alt="" class="h-9 w-auto shrink-0" aria-hidden="true">
      <span>BANANU<span class="text-lime">SPORT</span>EVENT</span>
    </a>
    <nav aria-label="Utama" class="hidden items-center gap-5 rounded-full bg-graphite px-6 py-3 text-sm lg:flex xl:gap-6">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $route, $patterns]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has($route)): ?>
          <?php ($isActive = request()->routeIs(...$patterns)); ?>
          <a href="<?php echo e(route($route)); ?>" wire:navigate class="<?php echo \Illuminate\Support\Arr::toCssClasses(['whitespace-nowrap transition hover:text-lime', 'text-lime font-semibold' => $isActive]); ?>" <?php if($isActive): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </nav>
    <div class="flex shrink-0 items-center gap-2">
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['variant' => 'ghost','class' => 'hidden whitespace-nowrap lg:inline-flex','href' => ''.e(Route::has('login') ? route('login') : '#').'','wire:navigate' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'ghost','class' => 'hidden whitespace-nowrap lg:inline-flex','href' => ''.e(Route::has('login') ? route('login') : '#').'','wire:navigate' => true]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Masuk <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $attributes = $__attributesOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__attributesOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $component = $__componentOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__componentOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
      <button type="button" class="inline-flex size-12 items-center justify-center rounded-full border border-white/25 lg:hidden" aria-label="Menu" aria-controls="public-mobile-menu" x-bind:aria-expanded="mobileMenuOpen" x-on:click="mobileMenuOpen = !mobileMenuOpen">
        <svg x-show="!mobileMenuOpen" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
        <svg x-show="mobileMenuOpen" x-cloak class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
      </button>
      <?php echo e($headerCta ?? ''); ?>

    </div>
  </div>
  <nav id="public-mobile-menu" aria-label="Navigasi utama mobile" x-show="mobileMenuOpen" x-cloak x-on:keydown.escape.window="mobileMenuOpen = false" class="border-t border-white/10 px-5 py-4 lg:hidden">
    <div class="mx-auto grid max-w-300 gap-1">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label, $route, $patterns]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(Route::has($route)): ?>
          <?php ($isActive = request()->routeIs(...$patterns)); ?>
          <a href="<?php echo e(route($route)); ?>" wire:navigate x-on:click="mobileMenuOpen = false" class="<?php echo \Illuminate\Support\Arr::toCssClasses(['rounded-lg px-4 py-3 text-sm font-semibold transition', 'bg-graphite text-lime' => $isActive, 'hover:bg-graphite' => !$isActive]); ?>" <?php if($isActive): ?> aria-current="page" <?php endif; ?>><?php echo e($label); ?></a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['variant' => 'ghost','class' => 'mt-2 w-full justify-center','href' => ''.e(Route::has('login') ? route('login') : '#').'','wire:navigate' => true,'xOn:click' => 'mobileMenuOpen = false']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'ghost','class' => 'mt-2 w-full justify-center','href' => ''.e(Route::has('login') ? route('login') : '#').'','wire:navigate' => true,'x-on:click' => 'mobileMenuOpen = false']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Masuk <?php echo $__env->renderComponent(); ?>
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
  </nav>
  <?php echo e($hero ?? ''); ?>

</header>
<main id="content" tabindex="-1" class="flex-1"><?php echo e($slot); ?></main>
<footer class="on-dark bg-midnight text-on-dark-muted">
  <div class="mx-auto grid max-w-300 gap-8 px-5 py-12 text-sm sm:grid-cols-2 lg:grid-cols-4">
    <div>
      <div class="flex items-center gap-2">
        <img src="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>?v=2" alt="" class="h-7 w-auto shrink-0">
        <b class="text-[17px] text-white">BANANU<span class="text-lime">SPORT</span>EVENT</b>
      </div>
      <p class="mt-3 leading-relaxed">Platform manajemen event dan kompetisi olahraga.</p>
    </div>
    <div>
      <b class="text-white">Jelajahi</b>
      <p class="mt-2 leading-8">
        <a class="block hover:text-lime" href="<?php echo e(route('public.event')); ?>" wire:navigate>Event</a>
        <a class="block hover:text-lime" href="<?php echo e(route('public.pertandingan')); ?>" wire:navigate>Pertandingan</a>
        <a class="block hover:text-lime" href="<?php echo e(route('public.klasemen')); ?>" wire:navigate>Klasemen</a>
      </p>
    </div>
    <div>
      <b class="text-white">Platform</b>
      <p class="mt-2 leading-8">
        <a class="block hover:text-lime" href="<?php echo e(route('public.tentang')); ?>" wire:navigate>Tentang</a>
        <a class="block hover:text-lime" href="<?php echo e(route('public.privacy')); ?>" wire:navigate>Privasi</a>
      </p>
    </div>
    <div><b class="text-white">Ikuti</b><p class="mt-2 leading-8">@bananusportevent_org</p></div>
  </div>
</footer>
</body>
</html>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/layouts/public.blade.php ENDPATH**/ ?>