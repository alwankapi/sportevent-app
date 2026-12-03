<?php $__env->startSection('content'); ?>
<div class="space-y-6">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <p class="label">Manajemen Turnamen</p>
      <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight"><?php echo e($title); ?></h1>
      <p class="mt-2 text-sm text-muted">Kelola struktur grup/tahap, jadwal pertandingan, bracket, dan status setiap kompetisi.</p>
    </div>
    <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['href' => ''.e(route('internal.competitions.create')).'','class' => 'min-h-11 px-5 text-sm']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => ''.e(route('internal.competitions.create')).'','class' => 'min-h-11 px-5 text-sm']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
+ Tambah Kompetisi <?php echo $__env->renderComponent(); ?>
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

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?>
    <p role="status" class="rounded-card border border-success/30 bg-success/10 p-4 text-sm font-semibold text-success"><?php echo e(session('status')); ?></p>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($competitions->isEmpty()): ?>
    <?php if (isset($component)) { $__componentOriginal3607a477fdef7402bc742abad5df9c51 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3607a477fdef7402bc742abad5df9c51 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty-state','data' => ['title' => 'Belum ada kompetisi','text' => 'Kompetisi dibuat di dalam Event. Pastikan event sudah dibuat, lalu tambahkan kompetisi.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty-state'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Belum ada kompetisi','text' => 'Kompetisi dibuat di dalam Event. Pastikan event sudah dibuat, lalu tambahkan kompetisi.']); ?>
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
    <div class="overflow-x-auto rounded-card border border-line bg-white" role="region" aria-label="Daftar kompetisi" tabindex="0">
      <table class="w-full text-left text-sm">
        <thead class="border-b border-line text-xs uppercase tracking-wider text-muted">
          <tr>
            <th scope="col" class="p-4">Kompetisi</th>
            <th scope="col" class="p-4">Event</th>
            <th scope="col" class="p-4">Cabang Olahraga</th>
            <th scope="col" class="p-4">Status</th>
            <th scope="col" class="p-4">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-line-subtle">
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $competitions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $competition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php
              $statusLabel = match($competition->status) {
                  'draft' => 'Draft',
                  'registration_open' => 'Pendaftaran Dibuka',
                  'ongoing' => 'Berlangsung',
                  'completed' => 'Selesai',
                  default => ucfirst($competition->status),
              };
            ?>
            <tr class="align-top">
              <th scope="row" class="p-4 font-semibold text-midnight">
                <p><?php echo e($competition->name); ?></p>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($competition->description): ?>
                  <p class="mt-1 text-xs font-normal text-muted"><?php echo e(Str::limit($competition->description, 60)); ?></p>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
              </th>
              <td class="p-4 text-muted"><?php echo e($competition->event->name ?? '—'); ?></td>
              <td class="p-4 text-muted"><?php echo e($competition->sport->name ?? '—'); ?></td>
              <td class="p-4">
                <span class="<?php echo \Illuminate\Support\Arr::toCssClasses([
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold',
                  'bg-lime text-midnight' => $competition->status === 'registration_open',
                  'bg-midnight text-lime' => $competition->status === 'ongoing',
                  'bg-success/10 text-success' => $competition->status === 'completed',
                  'bg-line-subtle text-muted' => ! in_array($competition->status, ['registration_open', 'ongoing', 'completed'], true),
                ]); ?>">
                  <?php echo e($statusLabel); ?>

                </span>
              </td>
              <td class="p-4">
                <div class="flex flex-wrap items-center gap-2">
                  <a href="<?php echo e(route('internal.competitions.structure', $competition)); ?>" class="inline-flex min-h-11 items-center rounded-full border border-line px-4 text-xs font-semibold text-midnight hover:bg-line-subtle">
                    Struktur <span class="visually-hidden"><?php echo e($competition->name); ?></span>
                  </a>
                  <a href="<?php echo e(route('internal.competitions.matches.index', $competition)); ?>" class="inline-flex min-h-11 items-center rounded-full bg-lime px-4 text-xs font-semibold text-midnight hover:bg-lime-hover">
                    Jadwal <span class="visually-hidden"><?php echo e($competition->name); ?></span>
                  </a>
                  <a href="<?php echo e(route('internal.competitions.edit', $competition)); ?>" class="inline-flex min-h-11 items-center font-semibold text-midnight underline hover:text-muted">
                    Edit <span class="visually-hidden"><?php echo e($competition->name); ?></span>
                  </a>
                </div>
              </td>
            </tr>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div><?php echo e($competitions->links()); ?></div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/competitions/index.blade.php ENDPATH**/ ?>