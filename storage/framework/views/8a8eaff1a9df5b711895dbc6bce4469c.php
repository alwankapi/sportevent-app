<?php $__env->startSection('content'); ?>
<a class="inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.registration-submissions.index')); ?>">Kembali ke pengajuan pendaftaran</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold"><?php echo e($title); ?></h1>
<p class="mt-3 text-text-secondary"><?php echo e($submission->competition->event->name); ?> · <?php echo e($submission->competition->name); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?><p role="status" class="mt-6 border border-border bg-surface p-4"><?php echo e(session('status')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?><div data-form-errors tabindex="-1" role="alert" class="mt-6 border border-accent-600 p-4"><ul class="list-disc pl-5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li><?php echo e($error); ?></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<section class="mt-8 border border-border bg-surface p-5" aria-labelledby="team-heading">
    <h2 id="team-heading" class="text-xl font-bold"><?php echo e($submission->team_name); ?></h2>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->logo_path): ?>
        <img src="<?php echo e(route('internal.registration-submissions.logo', $submission)); ?>" alt="Logo <?php echo e($submission->team_name); ?>" width="128" height="128" class="mt-4 size-32 object-contain">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <dl class="mt-5 space-y-3 break-words">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->reference_code): ?>
        <div><dt class="font-semibold">Kode referensi</dt><dd class="num font-mono"><?php echo e($submission->reference_code); ?></dd></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <div><dt class="font-semibold">Status</dt><dd><?php echo e(['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status); ?></dd></div>
        <div><dt class="font-semibold">Organisasi</dt><dd><?php echo e($submission->organization_name ?: '—'); ?></dd></div>
        <div><dt class="font-semibold">Kota</dt><dd><?php echo e($submission->city ?: '—'); ?></dd></div>
        <div><dt class="font-semibold">Nama kontak</dt><dd><?php echo e($submission->contact_name); ?></dd></div>
        <div><dt class="font-semibold">Telepon kontak</dt><dd><?php echo e($submission->contact_phone); ?></dd></div>
        <div><dt class="font-semibold">Email kontak</dt><dd><?php echo e($submission->contact_email ?: '—'); ?></dd></div>
        <div><dt class="font-semibold">Diajukan</dt><dd><?php echo e($submission->submitted_at?->format('d/m/Y H:i')); ?></dd></div>
        <div><dt class="font-semibold">Persetujuan privasi</dt><dd><?php echo e($submission->privacy_notice_version); ?> · <?php echo e($submission->privacy_accepted_at?->format('d/m/Y H:i')); ?></dd></div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->reviewed_at): ?>
        <div><dt class="font-semibold">Ditinjau</dt><dd><?php echo e($submission->reviewed_at->format('d/m/Y H:i')); ?></dd></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->review_reason): ?>
        <div><dt class="font-semibold">Alasan keputusan</dt><dd class="whitespace-pre-line"><?php echo e($submission->review_reason); ?></dd></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->approvedTeamCompetition): ?>
        <div><dt class="font-semibold">Tim peserta resmi</dt><dd><?php echo e($submission->approvedTeamCompetition->team->name); ?></dd></div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </dl>
</section>

<section class="mt-8" aria-labelledby="players-heading">
<h2 id="players-heading" class="text-xl font-bold">Daftar pemain</h2>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->players->isEmpty()): ?>
    <p class="mt-5 border-y border-border py-6">Belum ada pemain dalam pengajuan ini.</p>
<?php else: ?>
<div class="mt-5 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar pemain pengajuan" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary"><?php echo e($submission->players->count()); ?> pemain diajukan. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Nama</th><th scope="col" class="p-4">Nomor punggung</th><th scope="col" class="p-4">Posisi</th></tr></thead>
    <tbody>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $submission->players; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $player): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <tr class="border-b border-border align-top"><th scope="row" class="p-4 font-medium break-words"><?php echo e($player->full_name); ?></th><td class="p-4"><?php echo e($player->jersey_number); ?></td><td class="p-4"><?php echo e($player->position); ?></td></tr>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </tbody>
</table>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</section>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->status === 'pending' && $canReview): ?>
<section class="mt-8" aria-labelledby="review-heading">
    <h2 id="review-heading" class="text-xl font-bold">Keputusan pengajuan</h2>
    <p class="mt-3 text-text-secondary">Persetujuan membuat tim peserta dan roster resmi. Penolakan tidak membuat peserta resmi.</p>
    <div class="mt-5 grid gap-8 xl:grid-cols-2">
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['approve' => 'Setujui pengajuan', 'reject' => 'Tolak pengajuan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <form method="POST" action="<?php echo e(route('internal.registration-submissions.'.$action, $submission)); ?>" class="space-y-5 border border-border bg-surface p-5">
            <?php echo csrf_field(); ?>
            <label for="review-reason-<?php echo e($action); ?>" class="block font-semibold">Alasan <?php echo e($action === 'approve' ? 'persetujuan' : 'penolakan'); ?> (wajib)</label>
            <p id="reason-help-<?php echo e($action); ?>" class="text-sm text-text-secondary">Isi alasan keputusan, 3–2000 karakter.</p>
            <textarea id="review-reason-<?php echo e($action); ?>" name="review_reason" required minlength="3" maxlength="2000" rows="4" aria-describedby="reason-help-<?php echo e($action); ?><?php echo e($errors->has('review_reason') ? ' review-reason-error' : ''); ?>" <?php if($errors->has('review_reason')): ?> aria-invalid="true" <?php endif; ?> class="w-full rounded-lg border border-border p-3"><?php echo e(old('review_reason')); ?></textarea>
            <button type="submit" class="min-h-12 rounded-lg border border-accent-600 px-5 font-semibold text-accent-700"><?php echo e($label); ?></button>
        </form>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['review_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="review-reason-error" class="mt-3 text-accent-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</section>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/registrations/show.blade.php ENDPATH**/ ?>