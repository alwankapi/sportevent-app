<?php $__env->startSection('content'); ?>
<h1 id="content" tabindex="-1" class="text-3xl font-bold"><?php echo e($title); ?></h1>
<p class="mt-3 text-text-secondary">Pengajuan dalam cakupan akses Anda. Buka detail untuk meninjau data tim dan pemain.</p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($submissions->isEmpty()): ?>
    <p class="mt-8 border-y border-border py-8">Belum ada pengajuan pendaftaran yang dapat Anda akses pada halaman ini.</p>
<?php else: ?>
<div class="mt-8 overflow-x-auto border border-border bg-surface" role="region" aria-label="Daftar pengajuan pendaftaran" tabindex="0">
<table class="w-full text-left">
    <caption class="p-4 text-left text-sm text-text-secondary"><?php echo e($submissions->total()); ?> pengajuan dalam cakupan akses Anda. Geser tabel bila diperlukan.</caption>
    <thead class="border-y border-border"><tr><th scope="col" class="p-4">Tim</th><th scope="col" class="p-4">Event / kompetisi</th><th scope="col" class="p-4">Status</th><th scope="col" class="p-4">Diajukan</th><th scope="col" class="p-4">Tindakan</th></tr></thead>
    <tbody>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $submissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $submission): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <tr class="border-b border-border align-top">
            <th scope="row" class="p-4 font-medium break-words"><?php echo e($submission->team_name); ?></th>
            <td class="p-4"><?php echo e($submission->competition->event->name); ?> · <?php echo e($submission->competition->name); ?></td>
            <td class="p-4"><?php echo e(['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$submission->status] ?? $submission->status); ?></td>
            <td class="p-4"><?php echo e($submission->submitted_at?->format('d/m/Y H:i')); ?></td>
            <td class="p-4"><a class="relative inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.registration-submissions.show', $submission)); ?>">Detail <span class="visually-hidden"><?php echo e($submission->team_name); ?></span></a></td>
        </tr>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </tbody>
</table>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<div class="mt-6"><?php echo e($submissions->links()); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/registrations/index.blade.php ENDPATH**/ ?>