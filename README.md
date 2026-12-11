<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Phase 2 — shell dan pemeriksaan kualitas

Runtime: PHP 8.3, Composer 2, Node 22.23.5 (`.nvmrc`). Node 18 tidak kompatibel dengan Vite 8. Gunakan runtime Node yang sudah tersedia melalui `nvm use`, lalu:

```sh
composer install
npm ci
npm run build
php artisan test --compact
vendor/bin/pint --test
```

Route publik `/`, `/event`, `/pertandingan`, `/live`, `/klasemen`, `/statistik`, `/tentang` hanya kerangka berlabel, tanpa data domain. Status route internal terbaru dijelaskan pada bagian Phase 3 di bawah; holding shell bukan dashboard operasional.

Layout menggunakan Tailwind 4, token DESAIN, font Inter bila tersedia di perangkat dengan fallback system-ui; tidak mengunduh font pihak ketiga. Navigasi satu pohon HTML tetap terlihat dan membungkus pada layar kecil, tanpa menu JavaScript atau tombol kosong.

Konfigurasi bawaan locale `id`, timezone `Asia/Jakarta`; `.env` yang sudah ada tidak diubah. Untuk instalasi lama, periksa `APP_LOCALE` dan `APP_FALLBACK_LOCALE` sendiri bila masih `en`. Tidak ada migration, seeding, atau perubahan data pada Phase 2.

Workflow GitHub Actions memasang dependency, memeriksa Composer/Pint, membangun frontend, dan menjalankan PHPUnit. Workflow baru dapat dijalankan setelah project menjadi repository GitHub.

## Phase 3 — fondasi autentikasi (parsial)

Login/logout session tersedia tanpa registrasi publik atau kredensial seed. Login dibatasi lima kegagalan per email/IP selama satu menit; sesi diregenerasi setelah login dan diinvalidasi saat logout. Akun nonaktif ditolak dan sesi internalnya dihentikan pada request berikutnya. POST login/logout memakai CSRF.

`/admin` dan `/admin/dashboard` memerlukan akun aktif, role platform `super_admin`, serta permission `platform.dashboard.view`. Route internal lainnya tetap 403 setelah login. Role event/match tidak memberi izin platform; ability yang belum didefinisikan ditolak. Belum ada dashboard operasional, user management UI, assignment/revocation/expiry, workspace selector, Operator Home, atau resource policy/query scope event/match. Phase 3 belum memenuhi exit criteria.

### Persiapan database dan akun pertama

Perintah berikut **belum dijalankan pada database nyata**. Pemilik harus memeriksa koneksi database dalam `.env`, membuat backup, dan meninjau migration sebelum menjalankannya. Jangan gunakan `migrate:fresh` pada database berisi data.

```sh
cd /home/awank/Documents/sportevent-web/sportevent-app
php artisan migrate --pretend
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan admin:provision
```

Seeder hanya memasang role/permission platform secara idempotent; menjalankannya kembali juga memulihkan permission bawaan Super Admin yang pernah dicabut. Command provisioning memerlukan konfirmasi interaktif, email baru, nama, dan password tersembunyi 12–72 karakter. Jangan memasukkan password lewat argumen command atau shell history. User, role, dan audit provisioning disimpan atomik; akun lama tidak ditimpa. Simpan password pada password manager. Tidak ada akun/password default.

### Verifikasi lokal

```sh
source "$HOME/.nvm/nvm.sh"
nvm use
npm run build
php artisan test --compact
vendor/bin/pint --format agent
```

Tests memakai SQLite in-memory, bukan MySQL. Build terverifikasi dengan Node 22.23.5; Node 18 bawaan tidak cocok. Pint `--dirty` tidak tersedia sebelum folder menjadi repository Git. Uji constraint MySQL, assignment lintas event/match, browser manual, dan CI GitHub belum selesai. `.env` dan data pengguna tidak diubah.

## Phase 4 (partial): master data backend and admin UI

Implemented session-authenticated JSON endpoints at `/admin/core/v1/{sports|events|teams|players}`:

- `GET /`: paginated list (25 records); `GET /{id}`: detail.
- `POST /`: create; `PUT /{id}`: full validated update.
- `POST /{id}/archive`: archive event/team/player, deactivate sport. No DELETE endpoint.
- Send `Accept: application/json`; writes require authenticated session and normal Laravel CSRF token. No token API or public write fallback.
- Platform permissions control global masters. Event Admin needs active event assignment plus event-scoped role permission; list/detail/update/archive are scoped, expiry/revocation effective immediately. Platform `user_roles` alone never grants event access. Assignment management itself is not shipped.
- Event transitions: draft → published → ongoing → completed → archived; published may return to draft; any non-archived state may archive. Archived events cannot reopen. Publication timestamp is server-owned; media paths and creator cannot be mass-assigned through requests.
- Writes and audit commit together; audit contains actor/resource/action/status and changed field names, not private contact/birth-date values. Internal JSON includes authorized private fields; no public domain serializer/endpoint is shipped.
- Sports seeder inserts football, futsal, volleyball without overwriting existing edits. Permission seeder restores default role mappings when rerun.

### Apply locally (operator action)

Back up database first. These commands are additive; do not use `migrate:fresh` or rollback against user data.

```sh
php artisan migrate --pretend
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
php artisan admin:provision
php artisan db:seed --class=CoreMasterSeeder
```

Verification: 55 tests / 360 assertions passed on isolated SQLite memory database; Pint passed; Vite build passed with Node 22.23.5. Full migration up/down/up passed on isolated SQLite; fixed existing users-status index rollback ordering. No real database migration, `.env`, account, or user-data changes.

**Not complete:** operational dashboard aggregates, list search/filter, public publication pages, media upload/storage, event settings CRUD (schema only), assignment management/revocation UI and audit, MySQL integration/concurrency checks and browser accessibility/visual verification. Phase 4 exit criteria not met; master CRUD delivery only.

Admin UI: `/admin/masters/{sports|events|teams|players}` provides paginated lists, create/edit forms, and explicit archive confirmation. Navigation follows permissions; assigned Event Admins cannot see other events or global masters. Native Blade forms reuse JSON write validation/policies/audit; CSRF, linked server errors, retained input, escaped values, visible focus and keyboard-scrollable semantic tables included. Approved cream/charcoal/brick palette retained; antislop mode during. No browser review claimed.

## Menjalankan dengan Docker Compose

Baseline container terdiri dari tiga layanan di `docker-compose.yml`:

- `webserver`: Nginx 1.27 (port `${APP_PORT:-8080}:80`) yang melayani aset statis/hasil build Vite dan meneruskan PHP ke `app:9000`.
- `app`: PHP 8.3 FPM (`Dockerfile` multi-stage: `frontend` Node 22.23.5, `vendor` Composer 2 `--no-dev`, `webserver`, `development`, `production`) dengan volume persisten `app_storage` di `/var/www/html/storage/app`.
- `database`: MySQL 8.4 (`utf8mb4`) dengan volume persisten `mysql_data` di `/var/lib/mysql` (alias jaringan internal: `database` dan `db`).

File `.env`, `.env.*`, dan dump database lokal (`bananusport_db`, `bananusportevent_dev`, `*.sqlite`) dikecualikan melalui `.dockerignore` dan tidak pernah dimasukkan ke image produksi.

### Persiapan & Menjalankan Layanan

1. Validasi konfigurasi dan bangun image:

```sh
docker compose config --quiet
docker compose build
```

2. Siapkan variabel lingkungan runtime (salin `.env.example` atau `.env.production.example` untuk produksi), pastikan `APP_KEY`, `DB_PASSWORD`, dan `MYSQL_ROOT_PASSWORD` terisi kuat, lalu jalankan stack:

```sh
docker compose up -d
docker compose ps
```

3. Jalankan migrasi, seeding master idempotent, dan provisioning Super Admin (jangan gunakan `migrate:fresh` pada database yang sudah berisi data):

```sh
docker compose exec app php artisan migrate --pretend
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=RolePermissionSeeder --force
docker compose exec app php artisan db:seed --class=CoreMasterSeeder --force
docker compose exec app php artisan admin:provision
```

### Verifikasi & Operasional Harian

```sh
# Health check melalui Nginx
curl -fsS http://localhost:8080/health/live
curl -fsS http://localhost:8080/health/ready

# Melihat log layanan
docker compose logs -f webserver app database

# Menghentikan layanan (data pada volume mysql_data & app_storage tetap bertahan)
docker compose down
```

Untuk pengujian otomatis di container, bangun target `development` (`DOCKER_TARGET=development`) atau jalankan PHPUnit terhadap MySQL 8.4 sesuai alur `.github/workflows/ci.yml`.
