<?php $__env->startSection('content'); ?>
<a class="inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.competitions.matches.index', $match->competition)); ?>">Kembali ke jadwal</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold"><?php echo e($title); ?></h1>
<p class="mt-3 text-text-secondary"><?php echo e($match->competition->event->name); ?> · <?php echo e($match->competition->name); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?><p role="status" class="mt-6 border border-border bg-surface p-4"><?php echo e(session('status')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?><div role="alert" class="mt-6 border border-accent-600 bg-surface p-4"><ul class="list-disc pl-5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li><?php echo e($error); ?></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<section class="mt-8 border border-border bg-surface p-5" aria-labelledby="score-heading">
<h2 id="score-heading" class="text-xl font-bold"><?php echo e($match->homeTeam->team->name); ?> vs <?php echo e($match->awayTeam->team->name); ?></h2>
<p class="mt-2 text-text-secondary"><?php echo e($match->status); ?> · <?php echo e($match->starts_at?->format('d/m/Y H:i') ?: 'Waktu belum ditetapkan'); ?> · <?php echo e($match->venue?->venue?->name ?: 'Venue belum ditetapkan'); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$match->is_result_confirmed): ?>
<form method="POST" action="<?php echo e(route('internal.scores.status', $match)); ?>" class="mt-5 flex flex-wrap items-end gap-3">
<?php echo csrf_field(); ?>
<label class="block font-medium">Status pertandingan<select name="status" class="mt-2 min-h-12 rounded-lg border border-border p-3"><option value="scheduled" <?php if($match->status === 'scheduled'): echo 'selected'; endif; ?>>Scheduled</option><option value="live" <?php if($match->status === 'live'): echo 'selected'; endif; ?>>Live</option><option value="postponed" <?php if($match->status === 'postponed'): echo 'selected'; endif; ?>>Ditunda</option><option value="cancelled" <?php if($match->status === 'cancelled'): echo 'selected'; endif; ?>>Dibatalkan</option></select></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700">Perbarui status</button>
</form>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(!$match->is_result_confirmed): ?>
<section class="mt-6 border-t border-border pt-6" aria-labelledby="event-heading">
<h3 id="event-heading" class="text-lg font-bold">Catat event pertandingan</h3>
<form method="POST" action="<?php echo e(route('internal.scores.matches.events.store', $match)); ?>" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
<?php echo csrf_field(); ?>
<label class="block font-medium">Tim<select name="team_competition_id" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="">Pilih tim</option><option value="<?php echo e($match->home_team_competition_id); ?>"><?php echo e($match->homeTeam->team->name); ?></option><option value="<?php echo e($match->away_team_competition_id); ?>"><?php echo e($match->awayTeam->team->name); ?></option></select></label>
<label class="block font-medium">Jenis event<select name="event_type" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="goal">Gol</option><option value="yellow_card">Kartu kuning</option><option value="red_card">Kartu merah</option><option value="substitution">Pergantian</option><option value="point">Poin</option><option value="timeout">Timeout</option><option value="other">Lainnya</option></select></label>
<label class="block font-medium">Menit<input type="number" min="0" max="999" name="clock_minute" value="<?php echo e(old('clock_minute')); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium">Period/set<input type="number" min="1" max="99" name="period_number" value="<?php echo e(old('period_number')); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium sm:col-span-2">Catatan<input type="text" maxlength="500" name="note" value="<?php echo e(old('note')); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700 sm:col-span-2 lg:col-span-3">Catat event</button>
</form>
</section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->events->isNotEmpty()): ?>
<section class="mt-6" aria-labelledby="timeline-heading">
<h3 id="timeline-heading" class="text-lg font-bold">Timeline</h3>
<ol class="mt-3 divide-y divide-border border-y border-border"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $match->events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li class="py-3"><strong><?php echo e($event->occurred_at->format('H:i')); ?></strong><span class="ml-3"><?php echo e(str_replace('_', ' ', ucfirst($event->event_type))); ?></span><span class="ml-2 text-sm text-text-secondary"><?php echo e($event->teamCompetition?->team?->name); ?><?php echo e($event->clock_minute !== null ? ' · Menit '.$event->clock_minute : ''); ?><?php echo e($event->period_number !== null ? ' · Period '.$event->period_number : ''); ?><?php echo e($event->competitionRoster?->player?->full_name ? ' · '.$event->competitionRoster->player->full_name : ''); ?></span></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ol>
</section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->competition->sport->code === 'volleyball'): ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->is_result_confirmed): ?>
<p class="mt-6">Hasil sudah dikunci; perubahan skor set hanya melalui koreksi berizin dan tercatat.</p>
<ul class="mt-3 space-y-2">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $match->sets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $set): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<li>Set <?php echo e($set->set_number); ?>: <?php echo e($set->home_points); ?> – <?php echo e($set->away_points); ?></li>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</ul>
<?php else: ?>
<div class="mt-6 space-y-4">
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php for($setNumber = 1; $setNumber <= 5; $setNumber++): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<?php ($set = $match->sets->firstWhere('set_number', $setNumber)); ?>
<form method="POST" action="<?php echo e(route('internal.scores.matches.score.set', $match)); ?>" class="grid gap-3 border border-border p-4 sm:grid-cols-[auto_1fr_1fr_1fr] sm:items-end">
<?php echo csrf_field(); ?>
<input type="hidden" name="set_number" value="<?php echo e($setNumber); ?>">
<p class="min-h-12 font-semibold flex items-center">Set <?php echo e($setNumber); ?></p>
<label class="block">Home poin<input type="number" min="0" name="home_points" value="<?php echo e($set?->home_points ?? 0); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Away poin<input type="number" min="0" name="away_points" value="<?php echo e($set?->away_points ?? 0); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Status<select name="status" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"><option value="pending" <?php if(($set?->status ?? 'pending') === 'pending'): echo 'selected'; endif; ?>>Pending</option><option value="live" <?php if(($set?->status ?? '') === 'live'): echo 'selected'; endif; ?>>Live</option><option value="finished" <?php if(($set?->status ?? '') === 'finished'): echo 'selected'; endif; ?>>Finished</option></select></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700 sm:col-span-4">Simpan set <?php echo e($setNumber); ?></button>
</form>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
</div>
<form method="POST" action="<?php echo e(route('internal.scores.matches.score.finalize-volleyball', $match)); ?>" class="mt-6">
<?php echo csrf_field(); ?>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white" <?php if($match->is_result_confirmed): echo 'disabled'; endif; ?>>Kunci hasil volleyball</button>
</form>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php else: ?>
<form method="POST" action="<?php echo e(route('internal.scores.matches.score.finalize', $match)); ?>" class="mt-6 grid max-w-xl gap-4 sm:grid-cols-2">
<?php echo csrf_field(); ?>
<label class="block font-medium">Skor <?php echo e($match->homeTeam->team->name); ?><input type="number" min="0" name="home_score" value="<?php echo e(old('home_score', $match->home_score ?? 0)); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block font-medium">Skor <?php echo e($match->awayTeam->team->name); ?><input type="number" min="0" name="away_score" value="<?php echo e(old('away_score', $match->away_score ?? 0)); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-5 font-semibold text-white sm:col-span-2" <?php if($match->is_result_confirmed): echo 'disabled'; endif; ?>>Kunci hasil</button>
</form>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->is_result_confirmed): ?>
<section class="mt-8 border-t border-border pt-6" aria-labelledby="correction-heading">
<h3 id="correction-heading" class="text-lg font-bold">Koreksi hasil final</h3>
<form method="POST" action="<?php echo e(route('internal.scores.matches.score.correct', $match)); ?>" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
<?php echo csrf_field(); ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->competition->sport->code === 'volleyball'): ?>
<p id="set-correction-note" class="sm:col-span-2">Isi seluruh set hasil koreksi secara berurutan. Kosongkan kedua poin set terakhir yang tidak dimainkan. Skor akhir dihitung dari set sesuai aturan pertandingan. Alasan dan skor sebelum/sesudah dicatat; perubahan pemenang ditolak jika mengubah peserta pertandingan lanjutan yang sudah dimainkan.</p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php for($index = 0; $index < ($match->ruleSet->sport_config['best_of'] ?? 5); $index++): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
<?php ($set = $match->sets->firstWhere('set_number', $index + 1)); ?>
<input type="hidden" name="sets[<?php echo e($index); ?>][set_number]" value="<?php echo e($index + 1); ?>">
<label class="block">Set <?php echo e($index + 1); ?> home<input type="number" min="0" max="65535" name="sets[<?php echo e($index); ?>][home_points]" value="<?php echo e(old('sets.'.$index.'.home_points', $set?->home_points)); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Set <?php echo e($index + 1); ?> away<input type="number" min="0" max="65535" name="sets[<?php echo e($index); ?>][away_points]" value="<?php echo e(old('sets.'.$index.'.away_points', $set?->away_points)); ?>" class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
<?php else: ?>
<label class="block">Skor home<input type="number" min="0" name="home_score" value="<?php echo e($match->home_score); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<label class="block">Skor away<input type="number" min="0" name="away_score" value="<?php echo e($match->away_score); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border p-3"></label>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<label class="block sm:col-span-2">Alasan koreksi (wajib)<textarea name="reason" minlength="5" maxlength="2000" required rows="3" class="mt-2 w-full rounded-lg border border-border p-3"><?php echo e(old('reason')); ?></textarea></label>
<button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700 sm:col-span-2">Simpan koreksi</button>
</form>
</section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($match->resultRevisions->isNotEmpty()): ?>
<section class="mt-8" aria-labelledby="revision-heading"><h3 id="revision-heading" class="text-lg font-bold">Riwayat koreksi</h3><ul class="mt-3 space-y-2"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $match->resultRevisions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $revision): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li class="border-t border-border py-3"><strong><?php echo e($revision->occurred_at->format('d/m/Y H:i')); ?></strong><span class="block text-sm text-text-secondary"><?php echo e($revision->reason); ?></span></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul></section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/matches/score.blade.php ENDPATH**/ ?>