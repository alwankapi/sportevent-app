<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?php echo e($title ?? 'Konsol Operator'); ?></title>
  <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('media/logo-bananusportevent.svg')); ?>">
  <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::styles(); ?>

  <?php echo \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scriptConfig(); ?>

  <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="mx-auto flex min-h-screen max-w-md flex-col">
  <header class="on-dark bg-midnight px-5 py-4 text-white">
    <a href="<?php echo e(url('/operator')); ?>" class="text-sm text-on-dark-muted">← Pertandingan</a>
    <p class="mt-1 text-xs text-on-dark-muted"><?php echo e($subtitle ?? ''); ?></p>
  </header>
  <main class="flex-1 space-y-5 p-5"><?php echo e($slot); ?></main>
  <footer class="border-t border-line bg-white p-4"><?php echo e($footer ?? ''); ?></footer>
</body>
</html>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/layouts/operator.blade.php ENDPATH**/ ?>