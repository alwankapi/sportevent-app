<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap items-center justify-between gap-4">
    <h1 id="content" tabindex="-1" class="text-3xl font-bold"><?php echo e($title); ?></h1>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(\App\Support\CoreAccess::allows(auth()->user(), $resource, 'create')): ?>
        <a class="inline-flex min-h-12 items-center rounded-lg bg-accent-600 px-5 font-semibold text-white hover:bg-accent-700" href="<?php echo e(route('internal.masters.create', $resource)); ?>">Tambah <?php echo e($title); ?></a>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</div>
<p class="mt-3 text-text-secondary"><?php echo e($resource === 'events' ? 'Hanya event dalam cakupan akses Anda ditampilkan.' : 'Data master global. Bukan pendaftaran atau roster kompetisi.'); ?></p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(session('status')): ?><p role="status" class="mt-6 border border-border bg-surface p-4"><?php echo e(session('status')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?><div data-form-errors tabindex="-1" role="alert" class="mt-6 border border-accent-600 p-4"><?php echo e($errors->first()); ?></div><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($records->isEmpty()): ?>
    <p class="mt-8 border-y border-border py-8">Belum ada data yang dapat Anda akses.</p>
<?php else: ?>
<div class="mt-8 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar <?php echo e($title); ?>" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary"><?php echo e($records->total()); ?> data dalam cakupan akses Anda. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Nama</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Tindakan</th></tr></thead>
    <tbody>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $records; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <tr class="border-b border-border align-top">
            <th scope="row" class="p-4 font-medium break-words"><?php echo e($item->name ?? $item->full_name); ?></th>
            <td class="p-4"><?php echo e($resource === 'sports' ? ($item->is_active ? 'Aktif' : 'Nonaktif') : (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'][$item->status])); ?></td>
            <td class="p-4">
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('update', $item)): ?><a class="inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.masters.edit', [$resource, $item->id])); ?>">Ubah <span class="visually-hidden"><?php echo e($item->name ?? $item->full_name); ?></span></a><?php endif; ?>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('archive', $item)): ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($resource === 'sports' ? $item->is_active : $item->status !== 'archived'): ?>
                    <details class="mt-2">
                        <summary class="min-h-12 cursor-pointer py-3 underline"><?php echo e($resource === 'sports' ? 'Nonaktifkan' : 'Arsipkan'); ?></summary>
                        <form method="POST" action="<?php echo e(route('internal.masters.archive', [$resource, $item->id])); ?>" class="space-y-3 border-l-2 border-accent-600 pl-4">
                            <?php echo csrf_field(); ?>
                            <p>Arsipkan <?php echo e($item->name ?? $item->full_name); ?>? Data tidak dihapus; riwayat tetap tersimpan.</p>
                            <label class="flex min-h-12 items-center gap-3"><input type="checkbox" name="confirm_archive" value="1" required> Saya mengonfirmasi pengarsipan.</label>
                            <button class="min-h-12 rounded-lg border border-accent-600 px-4 text-accent-700" type="submit">Konfirmasi arsip</button>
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
<div class="mt-6"><?php echo e($records->links()); ?></div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/core/index.blade.php ENDPATH**/ ?>