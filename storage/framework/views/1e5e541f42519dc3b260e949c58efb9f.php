<?php $__env->startSection('content'); ?>
<a class="inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.competitions.matches.index', $match->competition)); ?>">Kembali ke jadwal</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold"><?php echo e($title); ?></h1>
<p class="mt-3 text-text-secondary"><?php echo e($match->competition->event->name); ?> · <?php echo e($match->competition->name); ?> · <?php echo e($match->round_name ?: 'Pertandingan'); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?><p role="status" class="mt-6 border border-border bg-surface p-4"><?php echo e(session('status')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?><div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li><?php echo e($error); ?></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<div class="mt-8 flex flex-wrap gap-3">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()->hasPermission('match_lineups.export_pdf') || auth()->user()->hasRole('super_admin')): ?>
<a class="min-h-12 inline-flex items-center rounded-lg border border-accent-600 px-5 font-semibold text-accent-700" href="<?php echo e(route('internal.competitions.matches.lineup.export', $match)); ?>" target="_blank">Buka cetak DSP</a>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>

<div class="mt-8 grid gap-8 xl:grid-cols-2">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = [$match->home_team_competition_id => $match->homeTeam, $match->away_team_competition_id => $match->awayTeam]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $teamId => $teamCompetition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($teamCompetition): ?>
<?php ($lineup = $lineups->firstWhere('team_competition_id', $teamId)); ?>
<section class="border border-border bg-surface p-5" aria-labelledby="lineup-<?php echo e($teamId); ?>">
<h2 id="lineup-<?php echo e($teamId); ?>" class="text-xl font-bold"><?php echo e($teamCompetition->team->name); ?></h2>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($lineup): ?><p class="mt-2 text-sm text-text-secondary">Versi <?php echo e($lineup->version); ?> · <?php echo e($lineup->status); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<form method="POST" action="<?php echo e(route('internal.competitions.matches.lineup.store', $match)); ?>" class="mt-5 space-y-5">
<?php echo csrf_field(); ?>
<input type="hidden" name="team_competition_id" value="<?php echo e($teamId); ?>">
<p class="text-sm text-text-secondary">Pilih pemain eligible dari roster tim untuk pertandingan ini.</p>
<?php ($rosters = $teamCompetition->rosters()->with('player')->whereIn('status', ['approved', 'active'])->orderBy('jersey_number')->get()); ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($rosters->isEmpty()): ?><p class="border-y border-border py-6">Belum ada roster aktif untuk tim ini.</p><?php else: ?>
<div class="space-y-3">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $rosters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $roster): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<?php ($selected = $lineup?->players->firstWhere('competition_roster_id', $roster->id)); ?>
<fieldset class="border border-border p-4">
<legend class="px-2 font-medium"><?php echo e($roster->jersey_number); ?> · <?php echo e($roster->player->full_name); ?> · <?php echo e($roster->position); ?></legend>
<label class="mt-3 flex min-h-12 items-center gap-3"><input type="checkbox" name="players[<?php echo e($loop->index); ?>][selected]" value="1" <?php if($selected): echo 'checked'; endif; ?> data-lineup-select> Pilih pemain</label>
<input type="hidden" name="players[<?php echo e($loop->index); ?>][competition_roster_id]" value="<?php echo e($roster->id); ?>">
<label class="mt-3 flex min-h-12 items-center gap-3"><input type="checkbox" name="players[<?php echo e($loop->index); ?>][is_starter]" value="1" <?php if($selected ? $selected->is_starter : true): echo 'checked'; endif; ?>> Pemain inti</label>
<label class="mt-3 block">Posisi/role<input name="players[<?php echo e($loop->index); ?>][lineup_role]" maxlength="30" value="<?php echo e(old('players.'.($loop->index).'.lineup_role', $selected?->lineup_role ?: 'player')); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="mt-3 block">Urutan tampil<input type="number" min="1" max="65535" name="players[<?php echo e($loop->index); ?>][sequence_number]" value="<?php echo e(old('players.'.($loop->index).'.sequence_number', $selected?->sequence_number)); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
</fieldset>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white">Simpan DSP tim</button>
</form>
</section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/matches/lineup.blade.php ENDPATH**/ ?>