<x-layouts.public title="Tentang">
  <div class="bg-page bg-cover bg-no-repeat" style="background-image: url('{{ asset('media/hero-background-light.svg') }}')">
    <div class="mx-auto max-w-4xl px-5 py-12">
      <nav aria-label="Breadcrumb" class="mb-6 text-sm font-medium">
        <a class="underline hover:text-muted" href="{{ route('public.home') }}" wire:navigate>Beranda</a>
        <span class="mx-2 text-muted">/</span>
        <span>Tentang</span>
      </nav>

      <div class="motion-hero">
        <p class="label">Tentang Platform</p>
        <h1 class="display mt-2 text-[min(10vw,3rem)] sm:text-6xl">BANANUSPORTEVENT</h1>
        <p class="mt-4 max-w-2xl text-[15px] leading-relaxed">
          Platform terpusat untuk mengelola berbagai event olahraga, cabang kompetisi, pendaftaran tim, jadwal pertandingan, daftar susunan pemain (DSP), hingga klasemen dan skor langsung secara transparan.
        </p>
      </div>

      <div data-stagger class="mt-10 grid gap-6 sm:grid-cols-2">
        <section class="card-interactive rounded-card border border-line bg-white p-6 hover:border-midnight">
          <p class="label">Multi-Event &amp; Multi-Sport</p>
          <h2 class="mt-2 text-lg font-semibold text-midnight">Satu identitas tim, banyak kompetisi</h2>
          <p class="mt-2 text-[15px] leading-relaxed text-muted">
            Master tim dan pemain dikelola secara global sehingga dapat mengikuti berbagai kompetisi tanpa duplikasi identitas, sementara daftar pemain kompetisi dan DSP tetap terisolasi per kompetisi dan per pertandingan.
          </p>
        </section>

        <section class="card-interactive rounded-card border border-line bg-white p-6 hover:border-midnight">
          <p class="label">Integritas &amp; Privasi</p>
          <h2 class="mt-2 text-lg font-semibold text-midnight">Data terverifikasi dan aman</h2>
          <p class="mt-2 text-[15px] leading-relaxed text-muted">
            Pendaftaran tim publik ditinjau terlebih dahulu sebelum masuk sebagai peserta resmi. Kontak penanggung jawab dijaga privat dan tidak pernah dipublikasikan.
          </p>
        </section>
      </div>

      <section data-reveal class="mt-6 rounded-card border border-line bg-white p-6 sm:p-8">
        <p class="label">Akses Cepat Publik</p>
        <h2 class="mt-2 text-lg font-semibold text-midnight">Jelajahi data kompetisi resmi</h2>
        <p class="mt-2 text-[15px] leading-relaxed text-muted">
          Seluruh informasi jadwal, skor langsung, klasemen, statistik, dan bagan gugur pada situs ini berasal langsung dari catatan resmi pertandingan yang telah dipublikasikan.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
          <x-ui.button href="{{ route('public.event') }}" wire:navigate>Lihat Event</x-ui.button>
          <x-ui.button variant="secondary" href="{{ route('public.pertandingan') }}" wire:navigate>Jadwal Pertandingan</x-ui.button>
          <x-ui.button variant="secondary" href="{{ route('public.privacy') }}" wire:navigate>Kebijakan Privasi</x-ui.button>
        </div>
      </section>
    </div>
  </div>
</x-layouts.public>
