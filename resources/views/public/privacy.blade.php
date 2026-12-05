<x-layouts.public title="Pemberitahuan Privasi">
  <div class="mx-auto max-w-3xl px-5 py-12">
    <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium text-muted">
      <a class="text-midnight underline hover:text-lime-hover" href="{{ route('public.home') }}" wire:navigate>Beranda</a>
      <span class="mx-2 text-line">/</span>
      <span class="text-midnight">Pemberitahuan Privasi</span>
    </nav>

    <p class="label">Privasi &amp; Data Pendaftaran</p>
    <h1 class="display mt-2 text-5xl text-midnight sm:text-6xl">Pemberitahuan Privasi</h1>
    <p class="num mt-3 text-sm text-muted">Versi {{ config('registration.privacy_policy_version') }}</p>

    <section class="mt-8 space-y-6 rounded-card bg-white p-6 sm:p-8">
      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">1. Data yang dikumpulkan</h2>
        <p class="text-[15px] leading-relaxed text-muted">Saat mendaftarkan tim tanpa akun, sistem mengumpulkan identitas tim (nama tim, logo opsional, organisasi, kota), kontak penanggung jawab (nama, nomor seluler/WhatsApp, email opsional), serta daftar awal pemain (nama lengkap, nomor punggung, posisi, NIK, pas foto, dan foto KTP). NIK, pas foto, dan foto KTP wajib untuk verifikasi identitas pemain. Pendaftar harus memiliki izin pemain atau wali yang sah untuk mengirim data tersebut.</p>
      </div>

      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">2. Kerahasiaan kontak</h2>
        <p class="text-[15px] leading-relaxed text-muted">Kontak penanggung jawab, NIK, pas foto, dan foto KTP bersifat <strong class="text-midnight">privat</strong>. NIK disimpan terenkripsi; dokumen disimpan di penyimpanan privat dan hanya diakses admin berwenang untuk verifikasi, bukan untuk publikasi atau PDF DSP. Informasi kontak hanya diakses oleh administrator atau panitia penyelenggara yang berwenang untuk keperluan verifikasi pendaftaran dan tidak ditampilkan di halaman publik maupun dokumen daftar susunan pemain (DSP).</p>
      </div>

      <div class="space-y-2">
        <h2 class="display text-2xl text-midnight">3. Keamanan &amp; status pengajuan</h2>
        <p class="text-[15px] leading-relaxed text-muted">Pengajuan pendaftaran berstatus menunggu tinjauan (<code class="rounded bg-line-subtle px-1.5 py-0.5 text-xs text-midnight">pending</code>) dan belum menjadikan tim sebagai peserta resmi sebelum disetujui penyelenggara. Untuk pembatasan laju (rate limiting) dan pencegahan penyalahgunaan, alamat IP hanya disimpan dalam bentuk hash terenkripsi (HMAC) tanpa menyimpan IP mentah pada data pengajuan.</p>
      </div>

      <div class="pt-2">
        <x-ui.button variant="secondary" href="{{ route('public.home') }}" wire:navigate>Kembali ke beranda</x-ui.button>
      </div>
    </section>
  </div>
</x-layouts.public>
