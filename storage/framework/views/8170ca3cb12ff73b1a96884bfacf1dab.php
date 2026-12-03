<?php $__env->startSection('content'); ?>
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label"><?php echo e($resource === 'events' ? 'Manajemen Event' : 'Data Master Global'); ?></p>
      <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight"><?php echo e($title); ?></h1>
      <p class="mt-2 text-sm text-muted">
        <?php echo e($resource === 'events' ? 'Hanya event dalam cakupan akses Anda ditampilkan.' : 'Data master global. Bukan pendaftaran atau daftar pemain kompetisi.'); ?>

      </p>
    </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Support\CoreAccess::allows(auth()->user(), $resource, 'create')): ?>
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['href' => ''.e(route('internal.masters.create', $resource)).'','class' => 'min-h-11 px-5 text-sm']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('internal.masters.create', $resource)).'','class' => 'min-h-11 px-5 text-sm']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

        + Tambah <?php echo e($title); ?>

       <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $attributes = $__attributesOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__attributesOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $component = $__componentOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__componentOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success"><?php echo e(session('status')); ?></p>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-4 text-sm font-semibold text-danger">
      <?php echo e($errors->first()); ?>

    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($records->isEmpty()): ?>
    <?php if (isset($component)) { $__componentOriginal3607a477fdef7402bc742abad5df9c51 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3607a477fdef7402bc742abad5df9c51 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty-state','data' => ['title' => 'Belum ada data yang dapat Anda akses','text' => 'Tambahkan data baru sesuai izin Anda untuk mulai mengelola '.e(strtolower($title)).'.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Belum ada data yang dapat Anda akses','text' => 'Tambahkan data baru sesuai izin Anda untuk mulai mengelola '.e(strtolower($title)).'.']); ?>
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
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar <?php echo e($title); ?>" tabindex="0">
      <table class="w-full text-left text-sm">
        <caption class="border-b border-line-subtle px-5 py-3 text-left text-xs text-muted">
          <?php echo e($records->total()); ?> data dalam cakupan akses Anda.
        </caption>
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Nama</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Tindakan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php
              $statusText = $resource === 'sports'
                  ? ($item->is_active ? 'Aktif' : 'Nonaktif')
                  : (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'][$item->status] ?? $item->status);
              $isPositive = $resource === 'sports'
                  ? (bool) $item->is_active
                  : in_array($item->status, ['active', 'published', 'ongoing'], true);
            ?>
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight break-words"><?php echo e($item->name ?? $item->full_name); ?></th>
              <td class="p-4">
                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-success/10 text-success' => $isPositive,
                  'bg-line-subtle text-muted' => ! $isPositive,
                ]); ?>">
                  <?php echo e($statusText); ?>

                </span>
              </td>
              <td class="p-4">
                <div class="flex flex-wrap items-center gap-3">
                  <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $item)): ?>
                    <a class="inline-flex min-h-11 items-center font-semibold text-midnight underline hover:text-muted" href="<?php echo e(route('internal.masters.edit', [$resource, $item->id])); ?>">
                      Ubah <span class="visually-hidden"><?php echo e($item->name ?? $item->full_name); ?></span>
                    </a>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($resource === 'events'): ?>
                      <a class="inline-flex min-h-11 items-center font-semibold text-midnight underline hover:text-muted" href="<?php echo e(route('internal.events.settings.index', $item->id)); ?>">
                        Pengaturan <span class="visually-hidden"><?php echo e($item->name); ?></span>
                      </a>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                  <?php endif; ?>
                </div>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('archive', $item)): ?>
                  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($resource === 'sports' ? $item->is_active : $item->status !== 'archived'): ?>
                    <details class="mt-2">
                      <summary class="inline-flex min-h-11 cursor-pointer items-center text-xs font-semibold text-danger underline">
                        <?php echo e($resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan'); ?>

                      </summary>
                      <form method="POST" action="<?php echo e(route('internal.masters.archive', [$resource, $item->id])); ?>" class="mt-2 space-y-3 rounded-xl border border-danger/30 bg-danger/5 p-4">
                        <?php echo csrf_field(); ?>
                        <p class="text-xs text-midnight">Arsipkan <?php echo e($item->name ?? $item->full_name); ?>? Data tidak dihapus; riwayat tetap tersimpan.</p>
                        <label class="flex min-h-11 items-center gap-3 text-xs font-medium text-midnight">
                          <input type="checkbox" name="confirm_archive" value="1" required class="size-4">
                          Saya mengonfirmasi pengarsipan.
                        </label>
                        <button class="min-h-11 rounded-full border border-danger px-4 text-xs font-semibold text-danger hover:bg-danger/10" type="submit">
                          Konfirmasi arsip
                        </button>
                      </form>
                    </details>
                  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div><?php echo e($records->links()); ?></div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/core/index.blade.php ENDPATH**/ ?>