<?php $__env->startSection('content'); ?>
<div class="space-y-6">
  <div>
    <p class="label">Verifikasi Peserta</p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight"><?php echo e($title); ?></h1>
    <p class="mt-2 text-sm text-muted">Pengajuan dalam cakupan akses Anda. Buka detail untuk meninjau data tim dan pemain.</p>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submissions->isEmpty()): ?>
    <?php if (isset($component)) { $__componentOriginal3607a477fdef7402bc742abad5df9c51 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3607a477fdef7402bc742abad5df9c51 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty-state','data' => ['title' => 'Belum ada pengajuan pendaftaran','text' => 'Pengajuan tim baru dari halaman pendaftaran publik akan muncul di sini.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Belum ada pengajuan pendaftaran','text' => 'Pengajuan tim baru dari halaman pendaftaran publik akan muncul di sini.']); ?>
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
  <?php else: ?>
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar pengajuan pendaftaran" tabindex="0">
      <table class="w-full text-left text-sm">
        <caption class="border-b border-line-subtle px-5 py-3 text-left text-xs text-muted">
          <?php echo e($submissions->total()); ?> pengajuan dalam cakupan akses Anda.
        </caption>
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Tim</th>
            <th scope="col" class="p-4">Event / kompetisi</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Diajukan</th>
            <th scope="col" class="p-4">Tindakan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $submissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $submission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php
              $statusLabel = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status;
            ?>
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight break-words"><?php echo e($submission->team_name); ?></th>
              <td class="p-4 text-muted"><?php echo e($submission->competition->event->name); ?> · <?php echo e($submission->competition->name); ?></td>
              <td class="p-4">
                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $submission->status === 'pending',
                  'bg-success/10 text-success' => $submission->status === 'approved',
                  'bg-danger/10 text-danger' => $submission->status === 'rejected',
                ]); ?>">
                  <?php echo e($statusLabel); ?>

                </span>
              </td>
              <td class="num p-4 text-muted"><?php echo e($submission->submitted_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i')); ?></td>
              <td class="p-4">
                <a class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle" href="<?php echo e(route('internal.registration-submissions.show', $submission)); ?>">
                  Detail <span class="visually-hidden"><?php echo e($submission->team_name); ?></span>
                </a>
              </td>
            </tr>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div><?php echo e($submissions->links()); ?></div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/registrations/index.blade.php ENDPATH**/ ?>