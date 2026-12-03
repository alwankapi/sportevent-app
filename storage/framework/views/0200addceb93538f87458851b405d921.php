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
<div class="mx-auto max-w-3xl space-y-6">
  <a class="inline-flex min-h-11 items-center text-sm font-semibold text-midnight underline hover:text-muted" href="<?php echo e(route('internal.masters.index', $resource)); ?>">← Kembali ke daftar</a>

  <div>
    <p class="label"><?php echo e(\App\Http\Controllers\CoreMasterPageController::LABELS[$resource]); ?></p>
    <h1 id="content" tabindex="-1" class="display mt-1 text-4xl sm:text-5xl text-midnight"><?php echo e($title); ?></h1>
    <p class="mt-2 text-sm text-muted">Kolom bertanda (wajib) harus diisi. Data privat hanya untuk pengelola berizin.</p>
  </div>

  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($errors->any()): ?>
    <div data-form-errors tabindex="-1" role="alert" class="rounded-card border border-danger/30 bg-danger/10 p-5">
      <h2 class="text-sm font-bold text-danger">Periksa isian berikut</h2>
      <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-danger">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $errors->messages(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => $messages): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
          <li><a class="underline" href="#<?php echo e($field); ?>"><?php echo e($messages[0]); ?></a></li>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
      </ul>
    </div>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

  <form
    method="POST"
    action="<?php echo e($model->exists ? route('internal.masters.update', [$resource, $model->id]) : route('internal.masters.store', $resource)); ?>"
    <?php if($resource === 'events'): ?> enctype="multipart/form-data" <?php endif; ?>
    class="space-y-6 rounded-card border border-line bg-white p-6"
  >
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
        <label for="<?php echo e($field); ?>" class="block text-sm font-semibold text-midnight"><?php echo e($label); ?><?php echo e($required ? ' (wajib)' : ''); ?></label>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($type === 'textarea'): ?>
          <textarea id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" rows="5" maxlength="<?php echo e($max); ?>" class="mt-2 w-full rounded-xl border border-line bg-white p-3" <?php if($errors->has($field)): ?> aria-invalid="true" aria-describedby="<?php echo e($field); ?>-error" <?php endif; ?>><?php echo e($value); ?></textarea>
        <?php else: ?>
          <input id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" type="<?php echo e($type); ?>" value="<?php echo e($value); ?>" <?php if($required): echo 'required'; endif; ?> <?php if($max): ?> maxlength="<?php echo e($max); ?>" <?php endif; ?> <?php if($field === 'founded_year'): ?> min="1901" max="<?php echo e(date('Y')); ?>" <?php endif; ?> <?php if($field === 'date_of_birth'): ?> max="<?php echo e(date('Y-m-d')); ?>" <?php endif; ?> <?php if($field === 'slug'): ?> pattern="[a-z0-9]+(-[a-z0-9]+)*" <?php elseif($field === 'code'): ?> pattern="[a-z][a-z0-9_]*" <?php endif; ?> <?php if(in_array($field, $identifierFields, true)): ?> autocorrect="off" autocapitalize="none" spellcheck="false" <?php endif; ?> <?php if($describedBy): ?> aria-describedby="<?php echo e(implode(' ', $describedBy)); ?>" <?php endif; ?> <?php if($errors->has($field)): ?> aria-invalid="true" <?php endif; ?> class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-4">
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(isset($hints[$field])): ?><p id="<?php echo e($field); ?>-hint" class="mt-1.5 text-xs text-muted"><?php echo e($hints[$field]); ?></p><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($field); ?>-error" class="mt-1.5 text-xs font-semibold text-danger"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $selects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $field => [$label, $options]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
      <div>
        <label for="<?php echo e($field); ?>" class="block text-sm font-semibold text-midnight"><?php echo e($label); ?> (wajib)</label>
        <select id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" required class="mt-2 min-h-12 w-full rounded-xl border border-line bg-white px-3" <?php if($field === 'status'): ?> aria-describedby="status-hint<?php echo e($errors->has($field) ? ' status-error' : ''); ?>" <?php elseif($errors->has($field)): ?> aria-describedby="<?php echo e($field); ?>-error" <?php endif; ?> <?php if($errors->has($field)): ?> aria-invalid="true" <?php endif; ?>>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <option value="<?php echo e($value); ?>" <?php if((string) old($field, $field === 'is_active' && $model->exists ? (int) $model->is_active : ($model->$field ?? array_key_first($options))) === (string) $value): echo 'selected'; endif; ?>><?php echo e($text); ?></option>
          <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
        </select>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($field === 'status'): ?>
          <p id="status-hint" class="mt-1.5 text-xs text-muted"><?php echo e($resource === 'events' ? 'Status mengikuti alur event. Waktu publikasi dikelola server. Event yang diarsipkan tidak dapat dibuka kembali.' : ($model->exists ? 'Tim dan pemain yang diarsipkan tidak dapat dibuka kembali.' : 'Data baru dapat diaktifkan atau dinonaktifkan; pengarsipan dilakukan setelah data dibuat.')); ?></p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="<?php echo e($field); ?>-error" class="mt-1.5 text-xs font-semibold text-danger"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>

    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($resource === 'events'): ?>
      <div class="space-y-3 rounded-xl border border-line bg-page p-5">
        <label for="poster" class="block text-sm font-semibold text-midnight">Poster / gambar event (opsional)</label>
        <p id="poster-hint" class="text-xs text-muted">Format JPG, PNG, atau WebP (maks. 4 MB, maks. 4096 × 4096 px). Ditampilkan pada kartu Event Unggulan di beranda dan daftar event publik.</p>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($model->exists && $model->poster_path): ?>
          <div class="flex flex-wrap items-center gap-4 pt-1">
            <img src="<?php echo e(route('internal.masters.events.poster', $model->id)); ?>" alt="Poster <?php echo e($model->name); ?>" class="h-32 w-24 rounded-xl border border-line object-cover">
            <label class="inline-flex min-h-11 items-center gap-2 text-sm font-medium text-danger">
              <input type="checkbox" name="remove_poster" value="1" <?php if(old('remove_poster')): echo 'checked'; endif; ?> class="size-4">
              Hapus poster saat ini
            </label>
          </div>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <input
          id="poster"
          name="poster"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          aria-describedby="poster-hint<?php echo e($errors->has('poster') ? ' poster-error' : ''); ?>"
          <?php if($errors->has('poster')): ?> aria-invalid="true" <?php endif; ?>
          class="block min-h-12 w-full rounded-xl border border-line bg-white p-3 text-sm"
        >
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['poster'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p id="poster-error" class="text-xs font-semibold text-danger"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
      </div>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div class="flex flex-wrap gap-3 pt-2">
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['type' => 'submit']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['type' => 'submit']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Simpan <?php echo e(\App\Http\Controllers\CoreMasterPageController::LABELS[$resource]); ?> <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $attributes = $__attributesOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__attributesOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
<?php if (isset($__componentOriginala8bb031a483a05f647cb99ed3a469847)): ?>
<?php $component = $__componentOriginala8bb031a483a05f647cb99ed3a469847; ?>
<?php unset($__componentOriginala8bb031a483a05f647cb99ed3a469847); ?>
<?php endif; ?>
      <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['variant' => 'secondary','href' => ''.e(route('internal.masters.index', $resource)).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'secondary','href' => ''.e(route('internal.masters.index', $resource)).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Batal <?php echo $__env->renderComponent(); ?>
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
  </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/awank/Projects/sportevent-app/resources/views/admin/core/form.blade.php ENDPATH**/ ?>