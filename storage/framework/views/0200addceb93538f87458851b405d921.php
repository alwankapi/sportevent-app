<?php $__env->startSection('content'); ?>
<?php
    $fields = match($resource) {
        'sports' => ['name' => ['Nama', 'text', 100, true], 'code' => ['Kode', 'text', 40, true], 'description' => ['Deskripsi', 'textarea', 10000, false]],
        'events' => ['name' => ['Nama', 'text', 180, true], 'slug' => ['Slug', 'text', 191, true], 'description' => ['Deskripsi', 'textarea', 10000, false], 'organizer_name' => ['Penyelenggara', 'text', 180, false], 'location' => ['Lokasi', 'text', 255, false], 'timezone' => ['Zona waktu IANA (contoh: Asia/Jakarta)', 'text', 64, true], 'starts_on' => ['Tanggal mulai', 'date', null, true], 'ends_on' => ['Tanggal selesai', 'date', null, true], 'contact_name' => ['Nama kontak privat', 'text', 150, false], 'contact_email' => ['Email kontak privat', 'email', 191, false], 'contact_phone' => ['Telepon kontak privat', 'tel', 30, false], 'website_url' => ['Situs web (https:// atau http://)', 'url', 500, false]],
        'teams' => ['name' => ['Nama', 'text', 180, true], 'slug' => ['Slug', 'text', 191, true], 'short_name' => ['Nama singkat', 'text', 40, false], 'organization_name' => ['Organisasi', 'text', 180, false], 'city' => ['Kota', 'text', 120, false], 'founded_year' => ['Tahun berdiri', 'number', null, false], 'manager_name' => ['Nama manajer privat', 'text', 150, false], 'contact_email' => ['Email kontak privat', 'email', 191, false], 'contact_phone' => ['Telepon kontak privat', 'tel', 30, false]],
        'players' => ['full_name' => ['Nama lengkap', 'text', 160, true], 'date_of_birth' => ['Tanggal lahir privat', 'date', null, false], 'nationality' => ['Kewarganegaraan', 'text', 100, false], 'external_reference' => ['Referensi eksternal privat', 'text', 100, false]],
    };
    $eventStatuses = ['draft' => 'Draft', 'published' => 'Dipublikasikan', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan'];
    $eventTransitions = [
        'draft' => ['draft', 'published', 'archived'],
        'published' => ['published', 'draft', 'ongoing', 'archived'],
        'ongoing' => ['ongoing', 'completed', 'archived'],
        'completed' => ['completed', 'archived'],
        'archived' => ['archived'],
    ];
    if ($resource === 'sports') {
        $selects = ['scoring_model' => ['Model skor', ['goal_based' => 'Berbasis gol', 'set_based' => 'Berbasis set']], 'is_active' => ['Status', [1 => 'Aktif', 0 => 'Nonaktif']]];
    } elseif ($resource === 'events') {
        $allowedKeys = $model->exists ? ($eventTransitions[$model->status] ?? ['draft']) : ['draft', 'published'];
        $options = array_intersect_key($eventStatuses, array_flip($allowedKeys));
        if (! $model->exists || ($model->status !== 'archived' && ! auth()->user()->can('archive', $model))) {
            unset($options['archived']);
        }
        $selects = ['status' => ['Status', $options]];
    } else {
        $options = ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'archived' => 'Diarsipkan'];
        if (! $model->exists || ($model->status !== 'archived' && ! auth()->user()->can('archive', $model))) {
            unset($options['archived']);
        }
        $selects = ['status' => ['Status', $options]];
    }
    $identifierFields = ['code', 'slug', 'timezone', 'website_url', 'contact_email'];
    $hints = [
        'code' => 'Diawali huruf kecil, diikuti huruf kecil, angka, atau garis bawah. Contoh: sepak_bola.',
        'slug' => 'Huruf kecil, angka, dan tanda hubung. Contoh: piala-kota-2027.',
    ];
?>
<a class="inline-flex min-h-12 items-center underline" href="<?php echo e(route('internal.masters.index', $resource)); ?>">Kembali ke daftar</a>
<h1 id="content" tabindex="-1" class="mt-4 text-3xl font-bold"><?php echo e($title); ?></h1>
<p class="mt-3 text-text-secondary">Kolom bertanda (wajib) harus diisi. Data privat hanya untuk pengelola berizin.</p>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
<div data-form-errors tabindex="-1" role="alert" class="mt-6 border border-accent-600 bg-surface p-4">
    <h2 class="font-semibold">Periksa isian berikut</h2>
    <ul class="mt-2 list-disc pl-5"><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->messages(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $messages): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><li><a class="underline" href="#<?php echo e($field); ?>"><?php echo e($messages[0]); ?></a></li><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?></ul>
</div>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<form method="POST" action="<?php echo e($model->exists ? route('internal.masters.update', [$resource, $model->id]) : route('internal.masters.store', $resource)); ?>" class="mt-8 max-w-3xl space-y-6">
    <?php echo csrf_field(); ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($model->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$label, $type, $max, $required]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <?php
            $value = $model->$field;
            if ($value instanceof \DateTimeInterface) { $value = $value->format('Y-m-d'); }
            $value = old($field, $value);
            $describedBy = [];
            if (isset($hints[$field])) { $describedBy[] = $field.'-hint'; }
            if ($errors->has($field)) { $describedBy[] = $field.'-error'; }
        ?>
        <div>
            <label for="<?php echo e($field); ?>" class="block font-medium"><?php echo e($label); ?><?php echo e($required ? ' (wajib)' : ''); ?></label>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($type === 'textarea'): ?>
                <textarea id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" rows="5" maxlength="<?php echo e($max); ?>" class="mt-2 w-full rounded-lg border border-border bg-surface p-3" <?php if($errors->has($field)): ?> aria-invalid="true" aria-describedby="<?php echo e($field); ?>-error" <?php endif; ?>><?php echo e($value); ?></textarea>
            <?php else: ?>
                <input id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" type="<?php echo e($type); ?>" value="<?php echo e($value); ?>" <?php if($required): echo 'required'; endif; ?> <?php if($max): ?> maxlength="<?php echo e($max); ?>" <?php endif; ?> <?php if($field === 'founded_year'): ?> min="1901" max="<?php echo e(date('Y')); ?>" <?php endif; ?> <?php if($field === 'date_of_birth'): ?> max="<?php echo e(date('Y-m-d')); ?>" <?php endif; ?> <?php if($field === 'slug'): ?> pattern="[a-z0-9]+(-[a-z0-9]+)*" <?php elseif($field === 'code'): ?> pattern="[a-z][a-z0-9_]*" <?php endif; ?> <?php if(in_array($field, $identifierFields, true)): ?> autocorrect="off" autocapitalize="none" spellcheck="false" <?php endif; ?> <?php if($describedBy): ?> aria-describedby="<?php echo e(implode(' ', $describedBy)); ?>" <?php endif; ?> <?php if($errors->has($field)): ?> aria-invalid="true" <?php endif; ?> class="mt-2 min-h-12 w-full rounded-lg border border-border bg-surface p-3">
            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($hints[$field])): ?><p id="<?php echo e($field); ?>-hint" class="mt-2 text-sm text-text-secondary"><?php echo e($hints[$field]); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($field); ?>-error" class="mt-2 text-accent-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $selects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$label, $options]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
        <div>
            <label for="<?php echo e($field); ?>" class="block font-medium"><?php echo e($label); ?> (wajib)</label>
            <select id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" required class="mt-2 min-h-12 w-full rounded-lg border border-border bg-surface p-3" <?php if($field === 'status'): ?> aria-describedby="status-hint<?php echo e($errors->has($field) ? ' status-error' : ''); ?>" <?php elseif($errors->has($field)): ?> aria-describedby="<?php echo e($field); ?>-error" <?php endif; ?> <?php if($errors->has($field)): ?> aria-invalid="true" <?php endif; ?>>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><option value="<?php echo e($value); ?>" <?php if((string) old($field, $field === 'is_active' && $model->exists ? (int) $model->is_active : ($model->$field ?? array_key_first($options))) === (string) $value): echo 'selected'; endif; ?>><?php echo e($text); ?></option><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </select>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($field === 'status'): ?><p id="status-hint" class="mt-2 text-sm text-text-secondary"><?php echo e($resource === 'events' ? 'Status mengikuti alur event. Waktu publikasi dikelola server. Event yang diarsipkan tidak dapat dibuka kembali.' : ($model->exists ? 'Tim dan pemain yang diarsipkan tidak dapat dibuka kembali.' : 'Data baru dapat diaktifkan atau dinonaktifkan; pengarsipan dilakukan setelah data dibuat.')); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($field); ?>-error" class="mt-2 text-accent-700"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    <button type="submit" class="min-h-12 rounded-lg bg-accent-600 px-6 font-semibold text-white hover:bg-accent-700">Simpan <?php echo e(\App\Http\Controllers\CoreMasterPageController::LABELS[$resource]); ?></button>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/core/form.blade.php ENDPATH**/ ?>