<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($title); ?></title>
<?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css']); ?>
<style>@media print { .actions { display: none; } body { margin: 0; } thead { display: table-header-group; } tr { break-inside: avoid; } }</style>
</head>
<body class="bg-white p-6 font-sans text-midnight">
<div class="actions mb-5">
    <button type="button" onclick="window.print()" class="min-h-11 rounded-full bg-lime px-5 py-2.5 text-sm font-semibold text-midnight hover:bg-lime-hover">Cetak / Simpan PDF</button>
</div>
<h1 class="display text-4xl text-midnight">Daftar Susunan Pemain</h1>
<p class="mt-2 text-sm text-muted"><?php echo e($match->competition->event->name); ?> · <?php echo e($match->competition->name); ?> · <?php echo e($match->match_number ?: 'Nomor belum ditetapkan'); ?></p>
<p class="num mt-1 text-sm text-muted">Jadwal: <?php echo e($match->starts_at ? $match->starts_at->format('d/m/Y H:i') : 'Belum ditetapkan'); ?> · Venue: <?php echo e($match->venue?->venue?->name ?: 'Belum ditetapkan'); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $lineups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $lineup): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<h2 class="mt-6 text-lg font-semibold text-midnight"><?php echo e($lineup->teamCompetition->team->name); ?></h2>
<p class="num mt-1 text-sm text-muted">Versi DSP <?php echo e($lineup->version); ?> · diperbarui <?php echo e($lineup->updated_at?->format('d/m/Y H:i') ?: 'belum tersedia'); ?></p>
<table class="mt-3 w-full border-collapse text-left text-sm">
<thead><tr class="bg-midnight text-white"><th class="border border-line p-2">No</th><th class="border border-line p-2">Nama</th><th class="border border-line p-2">Posisi</th><th class="border border-line p-2">Peran</th><th class="border border-line p-2">Status</th></tr></thead>
<tbody>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $lineup->players->sortBy([['is_starter','desc'],['sequence_number','asc']]); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $player): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<tr><td class="num border border-line p-2"><?php echo e($player->jersey_number_snapshot); ?></td><td class="border border-line p-2"><?php echo e($player->full_name_snapshot); ?></td><td class="border border-line p-2"><?php echo e($player->position_snapshot); ?></td><td class="border border-line p-2"><?php echo e($player->lineup_role); ?></td><td class="border border-line p-2"><?php echo e($player->is_starter ? 'Inti' : 'Cadangan'); ?></td></tr>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?><tr><td colspan="5" class="border border-line p-2 text-muted">Belum ada pemain tersimpan.</td></tr><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</tbody></table>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
<p class="num mt-6 text-sm text-muted">Dicetak: <?php echo e($printed_at->format('d/m/Y H:i:s')); ?></p>
</body>
</html>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/matches/lineup-print.blade.php ENDPATH**/ ?>