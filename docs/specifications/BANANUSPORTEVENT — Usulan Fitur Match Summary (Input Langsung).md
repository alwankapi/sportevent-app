# BANANUSPORTEVENT — Usulan Fitur Match Summary (Input Langsung)

Draft change request untuk PRD v1.1 · 12 Desember 2026 · Belum disetujui

## Tujuan dan ruang lingkup

Petugas mencatat pertandingan langsung di sistem saat pertandingan berlangsung, lalu mencetak Match Summary dalam bentuk PDF tanpa menulis di kertas atau mengetik ulang. Acuan tata letak adalah contoh Match Summary Hydroplus Soccer League Bandung 2026-2027.

Usulan ini menambah scope MVP. Saat ini PRD hanya mewajibkan PDF DSP. Cakupan awal usulan ini adalah sepak bola dan futsal, dengan aturan yang diatur per kompetisi. Volleyball membutuhkan format lembar tersendiri.

## Alur di lapangan

1. **Sebelum pertandingan:** admin mengisi nomor pertandingan, perangkat pertandingan, official tim, warna jersey, serta DSP inti, cadangan, dan kapten.
2. **Kickoff:** operator menekan Mulai Babak 1. Jam pertandingan berjalan berdasarkan waktu server.
3. **Selama pertandingan:** operator mencatat gol, kartu, dan pergantian. Babak dan menit terisi otomatis, tetapi bisa dikoreksi.
4. **Turun minum dan babak 2:** operator menutup babak 1, mencatat pergantian HT, lalu memulai babak 2.
5. **Selesai:** operator mengakhiri pertandingan dan sistem membentuk draft Match Summary.
6. **Verifikasi:** Match Commissioner atau admin berizin memeriksa lalu memfinalkan. PDF final siap dicetak.

## Layar operator

Layar dirancang untuk laptop, tablet, dan ponsel, dengan tombol besar dan sesedikit mungkin ketikan.

- **Gol:** pilih tim, lalu pemain yang sedang di lapangan. Assist dan gol bunuh diri bersifat opsional.
- **Kartu:** pilih tim, pemain atau cadangan, lalu kuning atau merah. Kuning kedua memunculkan konfirmasi kartu merah sesuai regulasi.
- **Pergantian:** pilih pemain keluar dan pemain masuk. Beberapa pasangan bisa disimpan sekaligus, dan pemain boleh masuk kembali bila kompetisi mengizinkan pergantian bebas.
- **Koreksi:** kejadian yang salah dibatalkan dengan alasan, tidak dihapus, sehingga riwayatnya tetap ada.
- **Status simpan:** setiap kejadian menampilkan Tersimpan, Menunggu sinkron, atau Gagal.

## Jika internet terputus

Kualitas sinyal di venue bisa berubah-ubah, jadi ini perlu masuk desain sejak awal. Halaman operator yang sudah terbuka tetap bisa mencatat. Kejadian disimpan sementara di perangkat dan dikirim saat koneksi kembali. Setiap kejadian memiliki ID unik agar pengiriman ulang tidak menggandakan gol atau pergantian.

Konsekuensi teknisnya, layar operator sebaiknya tidak bergantung penuh pada Livewire karena setiap aksinya memerlukan server. Gunakan JavaScript atau Alpine.js dengan endpoint tersendiri. Halaman admin tetap memakai Blade dan Livewire.

Untuk versi awal, hanya satu perangkat operator yang aktif per pertandingan.

## Requirement tambahan

| ID | Requirement | Prioritas |
| --- | --- | --- |
| FR-MSR-001 | Jam dan babak pertandingan dikelola sistem; menit kejadian terisi otomatis dan dapat dikoreksi. | Must |
| FR-MSR-002 | Operator mencatat gol, kartu, dan pergantian terhadap pemain dalam DSP. | Must |
| FR-MSR-003 | Pergantian menyimpan pemain keluar, pemain masuk, babak, dan menit; masuk kembali mengikuti regulasi kompetisi. | Must |
| FR-MSR-004 | Pencatatan tetap berjalan saat koneksi terputus sementara dan disinkronkan tanpa duplikasi. | Must |
| FR-MSR-005 | Admin mengisi perangkat pertandingan, official tim, warna jersey, cuaca, temperatur, dan penonton. | Must |
| FR-MSR-006 | Match Summary dibentuk otomatis dari data pertandingan, dengan status Draft dan Final. | Must |
| FR-MSR-007 | PDF dapat diunduh dan dicetak pengguna berizin; versi draft diberi tanda DRAFT. | Must |
| FR-MSR-008 | Koreksi setelah final menyimpan alasan, aktor, waktu, dan menghasilkan versi baru. | Must |
| FR-MSR-009 | Logo liga dan sponsor pada kop dapat diatur per event. | Should |

## Isi PDF

- **Kop:** logo, judul, dan nama kompetisi.
- **Informasi pertandingan:** nomor, tanggal dan kickoff, durasi, stadion, cuaca, temperatur, penonton.
- **Skor:** total, per babak, extra time dan penalti (hanya bila dipakai), beserta warna baju, celana, dan kaus kaki. PDF tidak memiliki kolom tanda tangan.
- **Tabel pemain:** nomor, posisi, nama, kapten, menit gol, kartu kuning, kartu merah, menit pergantian, urut kronologis.
- **Official dan perangkat:** pelatih kepala, manajer atau official, wasit, asisten, wasit cadangan, penilai wasit, Match Commissioner, General Coordinator, Media Officer, serta asal organisasinya.

Data yang tidak diisi dibiarkan kosong. PDF berisi data pemain usia anak, sehingga tidak dipublikasikan tanpa persetujuan penyelenggara.

## Perubahan struktur data

Nama tabel dan kolom berikut perlu diselaraskan dengan ERD.

| Tabel | Tambahan |
| --- | --- |
| matches | match\_number, weather, temperature\_c, attendance |
| match\_team\_details (baru) | match\_id, team\_competition\_id, shirt\_color, shorts\_color, socks\_color |
| match\_team\_staff (baru) | match\_id, team\_competition\_id, role, name |
| match\_officials | role, name, organization |
| match\_lineup\_players | is\_captain |
| match\_periods (baru) | match\_id, period, started\_at, ended\_at |
| match\_events | client\_uuid (unik), period, minute, stoppage\_minute, related\_player\_id, voided\_at, void\_reason, recorded\_by |
| match\_summaries (baru) | match\_id, version, status, snapshot, finalized\_by, finalized\_at |

Versi final menyimpan snapshot, sehingga perubahan nama atau roster di kemudian hari tidak mengubah dokumen lama.

## Kriteria penerimaan

| ID | Kriteria |
| --- | --- |
| AC-034 | Satu pertandingan dapat dicatat dari kickoff sampai selesai tanpa kertas. |
| AC-035 | Skor pada PDF sama dengan jumlah gol yang sah per babak. |
| AC-036 | Pemain yang berganti berkali-kali tampil dengan seluruh menitnya secara berurutan. |
| AC-037 | Kejadian yang dicatat saat offline tersinkron tepat satu kali. |
| AC-038 | Pengguna tanpa izin tidak dapat mengubah atau mengunduh Match Summary. |
| AC-039 | Koreksi setelah final tidak menimpa versi sebelumnya. |

## Keputusan dan hal yang masih terbuka

- **Pencatat:** operator pertandingan.
- **Perangkat:** laptop, tablet, atau ponsel, dengan kualitas sinyal yang bervariasi.
- **Tanda tangan:** tidak diperlukan pada PDF.
- **Warna jersey:** diasumsikan baju, celana, dan kaus kaki. Perlu dipastikan.
- **Extra time dan penalti:** tersedia sebagai opsi yang diaktifkan per kompetisi.
- **Jumlah pemain dan pergantian:** mengikuti aturan kompetisi dan diatur per kompetisi. Contoh acuan memakai 9 pemain inti (sepak bola 9 lawan 9, bukan futsal).
- **Masih terbuka:** siapa yang memfinalkan Match Summary. Usulan awal: admin atau Match Commissioner.

Sebelum dipakai di pertandingan resmi, lakukan uji coba di satu pertandingan dengan catatan kertas sebagai cadangan.
