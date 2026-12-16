# SwaCAM Air

Prototipe pencatatan meter air mandiri: pelanggan mengunggah foto, memeriksa angka hasil AI, melihat estimasi biaya simulasi, dan mengirim laporan untuk verifikasi operator. **Bukan aplikasi resmi PDAM/Lontara+, bukan penerbit tagihan, dan belum siap produksi.**

## Stack

Laravel 13 / PHP 8.5+, Inertia.js 3 / React 19 / TypeScript / Tailwind CSS 4 / shadcn/ui, Filament 5 / Livewire 4, MySQL, Redis, Laravel AI SDK (Gemini), Horizon, Fortify, dan Boost (dev). Target deployment: Hostinger VPS Linux, bukan shared hosting. Kebijakan paket dan scope ada di [PRD.md](PRD.md).

## Arsitektur

![Diagram arsitektur SwaCAM Air: Customer Interface (Inertia.js + React) dan Operator Dashboard (Filament + Livewire) menuju Laravel Backend dengan Tariff Engine, Anomaly Detection, Verification Engine, dan Audit Log; backend terhubung ke Google Gemini API, MySQL, Redis, Private Filesystem, serta Hostinger VPS. Integrasi Lontara+ dan Sistem PDAM masih berupa Mock API simulasi (P1).](docs/architecture.png)

Diagram di atas menggambarkan arsitektur prototipe dan rencana integrasi ekosistem Lontara+. **Integrasi Lontara+ dan Sistem PDAM masih berupa Mock API simulasi (P1), bukan integrasi resmi yang sudah berjalan.** Rincian scope dan batasan ada di [PRD.md](PRD.md).

## Setup lokal

1. Gunakan PHP 8.5+ dengan ekstensi Laravel, `gd`, `intl`, `pdo_mysql`, dan `zip`; `pdo_sqlite` diperlukan untuk tes terisolasi. Node.js 22+ dan Composer 2 diperlukan.
2. Jalankan `composer install` dan `npm ci`.
3. Salin `.env.example` ke `.env`, isi koneksi **database khusus proyek ini** dan Redis. Buat databasenya terlebih dahulu. Jangan gunakan database produksi untuk pengembangan atau tes.
4. Jalankan:

```sh
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Pelanggan masuk di `/login`; operator di `/operator/login`. Foto berada pada private local disk dan hanya disajikan melalui route berotorisasi. Jangan mengekspos `storage/app/private` dengan symlink publik.

### Windows / Laragon

Pilih PHP 8.5 di terminal atau panggil executable yang sesuai. `dev/php/extensions.ini` dapat dipakai sebagai direktori `PHP_INI_SCAN_DIR` untuk memuat ZIP dan PDO SQLite tambahan tanpa mengubah konfigurasi global Laragon.

Horizon memerlukan `pcntl`/`posix`, yang tidak tersedia pada PHP Windows. **Hanya untuk instalasi development Windows**:

```sh
composer install --ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix
```

Jangan mengabaikan persyaratan platform pada VPS Linux. Jalankan Horizon di Linux/WSL/container. Untuk pengujian job sederhana secara lokal, `php artisan queue:work redis --once` dapat dipakai, tetapi bukan bukti Horizon sudah teruji.

## Akun dan data demo

Aktifkan di `.env` lokal:

```dotenv
SWACAM_DEMO=true
SWACAM_DEMO_PASSWORD="isi-password-demo-sendiri"
SWACAM_AI_MODE=fixture
```

Kemudian `php artisan db:seed --class=DemoSeeder`.

| Akun        | Email                     |
| ----------- | ------------------------- |
| Pelanggan 1 | `pelanggan1@example.test` |
| Pelanggan 2 | `pelanggan2@example.test` |
| Operator    | `operator@example.test`   |

Password mengikuti `SWACAM_DEMO_PASSWORD`, bukan password bawaan dalam source. Seeder tidak mengganti password atau data akun yang sudah ada. Histori enam periode dan tarif Rp5.000/m³ adalah **simulasi**. Mode `fixture` mengembalikan contoh angka `001275` dan diberi label simulasi, bukan pembacaan foto nyata. Jangan menggunakan akun/password demo pada deployment publik produksi.

Untuk OCR live, gunakan `SWACAM_AI_MODE=live` dan isi `GEMINI_API_KEY` di `.env`. Foto dikirim melalui Laravel AI SDK ke Gemini setelah persetujuan pengguna. Model dapat diganti melalui `SWACAM_AI_MODEL`. Bila provider tidak tersedia, pengguna dapat memasukkan angka manual dengan foto tetap wajib. Kualitas OCR belum diukur pada dataset meter nyata.

## Pengujian

```sh
php artisan test
./vendor/bin/pint --test
npm run types:check
npm run check
npm run build
```

Suite default memakai SQLite in-memory, cache/session array, dan queue synchronous; tidak mengubah database `.env`. Pengujian meliputi tarif, nol depan, otorisasi lintas akun, bukti foto privat, idempotensi, koreksi/penolakan, audit, retensi foto, dan actions Filament. PHPStan tersedia sebagai pemeriksaan tambahan melalui `composer types:check`; belum dijadikan gate MVP.

Untuk menguji MySQL secara lokal, sediakan database **kosong dan khusus pengujian**, lalu override `DB_CONNECTION`, `DB_DATABASE`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` melalui environment proses sebelum menjalankan suite. `RefreshDatabase` dapat menghapus tabel dalam database pengujian tersebut. Jangan menunjuk database demo/produksi. Workflow GitHub menyiapkan service MySQL/Redis terisolasi.

Browser smoke test lokal telah menjalankan alur login pelanggan → upload fixture → konfirmasi angka → estimasi → kirim → koreksi operator melalui Filament → hasil koreksi terlihat di akun pelanggan. Tes browser tersebut memakai database preview terisolasi dan fixture AI, bukan API Gemini live atau integrasi PDAM.

## Operasional VPS

- Document root harus ke `public/`; HTTPS wajib, `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true`.
- Instal dependency produksi dengan `composer install --no-dev --optimize-autoloader`; jangan melewati platform checks. Build dengan `npm ci && npm run build`.
- Jalankan `php artisan migrate --force`, `php artisan config:cache`, dan `php artisan route:cache` setelah konfigurasi diverifikasi. Backup sebelum migrasi; jangan menjalankan `migrate:fresh` pada data nyata.
- Kelola `php artisan horizon` dengan Supervisor/systemd dan jalankan `php artisan horizon:terminate` setelah rilis agar supervisor memulai worker baru.
- Cron: jalankan `php artisan schedule:run` setiap menit. Job retensi foto dijadwalkan pukul 02.00 WITA dan menghapus foto berusia lebih dari 30 hari tanpa menghapus histori laporan.
- Redis/MySQL hanya dapat diakses secara privat; atur kapasitas, prefix environment, serta eviction Redis agar queue/session tidak terbuang.
- Backup MySQL dan foto privat; uji restore serta samakan retensi backup dengan kebijakan data. Penghapusan foto aktif tidak otomatis menghapus salinan backup.
- Dashboard Horizon hanya untuk operator berotorisasi. Registrasi publik dinonaktifkan. Role operator tidak dapat dipilih pelanggan.
- Batas upload aplikasi: JPEG/PNG/WebP, 10 MB, dimensi maksimal 4096×4096. Sesuaikan batas request web server/PHP di atas 10 MB.
- Boost hanya tooling development. `php artisan boost:install --mcp` menyiapkan konfigurasi agent lokal; jangan mempublish konfigurasi dengan path/kredensial lokal.

## Batasan saat ini

- Akses MySQL/Redis environment pengguna dan Horizon di Linux belum terverifikasi; deployment Hostinger belum dilakukan.
- Integrasi PDAM/Lontara+, tarif resmi, validasi kepemilikan sambungan nyata, pengukuran OCR, uji beban/concurrency lintas proses, dan kebijakan produksi masih memerlukan persetujuan/validasi.
- Grafik, PWA installable/offline, real-time, OAuth, pembayaran, serta pengaduan tidak termasuk implementasi P0 saat ini.
- Tampilan pengaturan akun masih memakai sebagian komponen/copy bawaan starter kit; polishing lanjutan bukan bukti kesiapan produksi.

Jangan commit `.env`, `.env.preview`, kredensial, foto pelanggan, database lokal, log, atau file browser test. `.env.example` hanya template tanpa rahasia.
