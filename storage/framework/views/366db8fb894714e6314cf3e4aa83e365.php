<?php if (isset($component)) { $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.public','data' => ['title' => 'Pemberitahuan Privasi']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.public'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Pemberitahuan Privasi']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

  <div class="mx-auto max-w-3xl px-5 py-12">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
      <a class="text-midnight underline hover:text-lime-hover" href="<?php echo e(route('public.home')); ?>" wire:navigate>Beranda</a>
      <span class="mx-2 text-line">/</span>
      <span class="text-midnight">Pemberitahuan Privasi</span>
    </nav>

    <p class="label">Privasi &amp; Data Pendaftaran</p>
    <h1 class="display mt-2 text-5xl text-midnight sm:text-6xl">Pemberitahuan Privasi</h1>
    <p class="num mt-3 text-sm text-muted">Versi <?php echo e(config('registration.privacy_policy_version')); ?></p>

    <section class="mt-8 space-y-6 rounded-card bg-white p-6 sm:p-8">
      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">1. Data yang dikumpulkan</h2>
        <p class="text-[15px] leading-relaxed text-muted">Saat mendaftarkan tim tanpa akun, sistem mengumpulkan identitas tim (nama tim, logo opsional, organisasi, kota), kontak penanggung jawab (nama, nomor seluler/WhatsApp, email opsional), serta daftar awal pemain (nama lengkap, nomor punggung, posisi).</p>
      </div>

      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">2. Kerahasiaan kontak</h2>
        <p class="text-[15px] leading-relaxed text-muted">Kontak penanggung jawab bersifat <strong class="text-midnight">privat</strong>. Informasi kontak hanya diakses oleh administrator atau panitia penyelenggara yang berwenang untuk keperluan verifikasi pendaftaran dan tidak ditampilkan di halaman publik maupun dokumen daftar susunan pemain (DSP).</p>
      </div>

      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">3. Keamanan &amp; status pengajuan</h2>
        <p class="text-[15px] leading-relaxed text-muted">Pengajuan pendaftaran berstatus menunggu tinjauan (<code class="rounded bg-line-subtle px-1.5 py-0.5 text-xs text-midnight">pending</code>) dan belum menjadikan tim sebagai peserta resmi sebelum disetujui penyelenggara. Untuk pembatasan laju (rate limiting) dan pencegahan penyalahgunaan, alamat IP hanya disimpan dalam bentuk hash terenkripsi (HMAC) tanpa menyimpan IP mentah pada data pengajuan.</p>
      </div>

      <div class="pt-2">
        <?php if (isset($component)) { $__componentOriginala8bb031a483a05f647cb99ed3a469847 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginala8bb031a483a05f647cb99ed3a469847 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.button','data' => ['variant' => 'secondary','href' => ''.e(route('public.home')).'','wire:navigate' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.button'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['variant' => 'secondary','href' => ''.e(route('public.home')).'','wire:navigate' => true]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
Kembali ke beranda <?php echo $__env->renderComponent(); ?>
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
    </section>
  </div>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $attributes = $__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__attributesOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd)): ?>
<?php $component = $__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd; ?>
<?php unset($__componentOriginal8c0e86a062c1c5bb6d0e151b7076f3fd); ?>
<?php endif; ?>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/public/privacy.blade.php ENDPATH**/ ?>