<?php $__env->startSection('content'); ?>
<div class="space-y-6">
  <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="<?php echo e(route('internal.registration-submissions.index')); ?>">← Kembali ke pengajuan pendaftaran</a>

  <div>
    <p class="label"><?php echo e($submission->competition->event->name); ?> · <?php echo e($submission->competition->name); ?></p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight"><?php echo e($title); ?></h1>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success"><?php echo e(session('status')); ?></p>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm text-danger">
      <ul class="list-disc pl-5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li><?php echo e($error); ?></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <section class="rounded-card border border-line bg-white p-6" aria-labelledby="team-heading">
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div>
        <p class="label">Identitas Pengajuan</p>
        <h2 id="team-heading" class="mt-1 text-xl font-semibold text-midnight"><?php echo e($submission->team_name); ?></h2>
      </div>
      <?php ($statusLabel = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status); ?>
      <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
        'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
        'bg-lime text-midnight' => $submission->status === 'pending',
        'bg-success/10 text-success' => $submission->status === 'approved',
        'bg-danger/10 text-danger' => $submission->status === 'rejected',
      ]); ?>">
        <?php echo e($statusLabel); ?>

      </span>
    </div>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->logo_path): ?>
      <img src="<?php echo e(route('internal.registration-submissions.logo', $submission)); ?>" alt="Logo <?php echo e($submission->team_name); ?>" width="128" height="128" class="mt-4 size-28 rounded-xl border border-line object-contain p-2">
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 break-words">
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->reference_code): ?>
        <div><dt class="label">Kode referensi</dt><dd class="num mt-1 font-mono font-semibold text-midnight"><?php echo e($submission->reference_code); ?></dd></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <div><dt class="label">Organisasi</dt><dd class="mt-1 text-midnight"><?php echo e($submission->organization_name ?: '—'); ?></dd></div>
      <div><dt class="label">Kota</dt><dd class="mt-1 text-midnight"><?php echo e($submission->city ?: '—'); ?></dd></div>
      <div><dt class="label">Nama kontak privat</dt><dd class="mt-1 font-medium text-midnight"><?php echo e($submission->contact_name); ?></dd></div>
      <div><dt class="label">Telepon kontak privat</dt><dd class="num mt-1 font-medium text-midnight"><?php echo e($submission->contact_phone); ?></dd></div>
      <div><dt class="label">Email kontak privat</dt><dd class="mt-1 text-midnight"><?php echo e($submission->contact_email ?: '—'); ?></dd></div>
      <div><dt class="label">Diajukan</dt><dd class="num mt-1 text-midnight"><?php echo e($submission->submitted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?></dd></div>
      <div><dt class="label">Persetujuan privasi</dt><dd class="num mt-1 text-midnight"><?php echo e($submission->privacy_notice_version); ?> · <?php echo e($submission->privacy_accepted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?></dd></div>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->reviewed_at): ?>
        <div><dt class="label">Ditinjau</dt><dd class="num mt-1 text-midnight"><?php echo e($submission->reviewed_at->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?></dd></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->approvedTeamCompetition): ?>
        <div><dt class="label">Tim peserta resmi</dt><dd class="mt-1 font-semibold text-midnight"><?php echo e($submission->approvedTeamCompetition->team->name); ?></dd></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->review_reason): ?>
        <div class="sm:col-span-2"><dt class="label">Alasan keputusan</dt><dd class="mt-1 whitespace-pre-line text-midnight"><?php echo e($submission->review_reason); ?></dd></div>
      <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </dl>
  </section>

  <section class="rounded-card border border-line bg-white p-6" aria-labelledby="players-heading">
    <h2 id="players-heading" class="text-lg font-semibold text-midnight">Daftar pemain</h2>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->players->isEmpty()): ?>
      <div class="mt-4">
        <?php if (isset($component)) { $__componentOriginal3607a477fdef7402bc742abad5df9c51 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3607a477fdef7402bc742abad5df9c51 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty-state','data' => ['title' => 'Belum ada pemain','text' => 'Belum ada pemain dalam pengajuan ini.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Belum ada pemain','text' => 'Belum ada pemain dalam pengajuan ini.']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3607a477fdef7402bc742abad5df9c51)): ?>
<?php $attributes = $__attributesOriginal3607a477fdef7402bc742abad5df9c51; ?>
<?php unset($__attributesOriginal3607a477fdef7402bc742abad5df9c51); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3607a477fdef7402bc742abad5df9c51)): ?>
<?php $component = $__componentOriginal3607a477fdef7402bc742abad5df9c51; ?>
<?php unset($__componentOriginal3607a477fdef7402bc742abad5df9c51); ?>
<?php endif; ?>
      </div>
    <?php else: ?>
      <div class="mt-4 overflow-x-auto rounded-xl border border-line" role="region" aria-label="Daftar pemain pengajuan" tabindex="0">
        <table class="w-full text-left text-sm">
          <caption class="border-b border-line-subtle px-4 py-2 text-left text-xs text-muted"><?php echo e($submission->players->count()); ?> pemain diajukan.</caption>
          <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
            <tr>
              <th scope="col" class="p-4">Nama</th>
              <th scope="col" class="p-4">Nomor punggung</th>
              <th scope="col" class="p-4">Posisi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-line-subtle">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $submission->players; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $player): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
              <tr class="align-top">
                <th scope="row" class="p-4 font-semibold text-midnight break-words"><?php echo e($player->full_name); ?></th>
                <td class="num p-4 text-midnight"><?php echo e($player->jersey_number); ?></td>
                <td class="p-4 text-muted"><?php echo e($player->position); ?></td>
              </tr>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </section>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submission->status === 'pending' && $canReview): ?>
    <section class="space-y-4" aria-labelledby="review-heading">
      <div>
        <h2 id="review-heading" class="text-lg font-semibold text-midnight">Keputusan pengajuan</h2>
        <p class="mt-1 text-sm text-muted">Persetujuan membuat tim peserta dan daftar pemain resmi. Penolakan tidak membuat peserta resmi.</p>
      </div>
      <div class="grid gap-6 xl:grid-cols-2">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = ['approve' => 'Setujui pengajuan', 'reject' => 'Tolak pengajuan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $action => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
          <form method="POST" action="<?php echo e(route('internal.registration-submissions.'.$action, $submission)); ?>" class="space-y-4 rounded-card border border-line bg-white p-6">
            <?php echo csrf_field(); ?>
            <label for="review-reason-<?php echo e($action); ?>" class="block text-sm font-semibold text-midnight">
              Alasan <?php echo e($action === 'approve' ? 'persetujuan (opsional)' : 'penolakan (wajib)'); ?>

            </label>
            <p id="reason-help-<?php echo e($action); ?>" class="text-xs text-muted">
              <?php echo e($action === 'approve' ? 'Opsional. Jika diisi, minimal 3–2000 karakter.' : 'Wajib diisi. Isi alasan keputusan, 3–2000 karakter.'); ?>

            </p>
            <textarea
              id="review-reason-<?php echo e($action); ?>"
              name="review_reason"
              <?php if($action === 'reject'): ?> required <?php endif; ?>
              minlength="3"
              maxlength="2000"
              rows="4"
              aria-describedby="reason-help-<?php echo e($action); ?><?php echo e($errors->has('review_reason') ? ' review-reason-error' : ''); ?>"
              <?php if($errors->has('review_reason')): ?> aria-invalid="true" <?php endif; ?>
              class="w-full rounded-xl border border-line bg-white p-3"
            ><?php echo e(old('review_reason')); ?></textarea>
            <button
              type="submit"
              class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                'min-h-12 rounded-full px-6 text-sm font-semibold transition',
                'bg-lime text-midnight hover:bg-lime-hover' => $action === 'approve',
                'border border-danger text-danger hover:bg-danger/10' => $action === 'reject',
              ]); ?>"
            >
              <?php echo e($label); ?>

            </button>
          </form>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
      </div>
      <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['review_reason'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="review-reason-error" class="text-sm font-semibold text-danger"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </section>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/registrations/show.blade.php ENDPATH**/ ?>