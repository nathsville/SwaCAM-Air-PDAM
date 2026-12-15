# PRD — SwaCAM Air

> Website/PWA pencatatan meter air mandiri untuk pelanggan PDAM Kota Makassar.

| Informasi   | Nilai                                                           |
| ----------- | --------------------------------------------------------------- |
| Versi       | 1.1 — Draft MVP, stack Laravel                                  |
| Tanggal     | 14 Desember 2026                                                |
| Status      | Rancangan untuk validasi tim, bukan spesifikasi integrasi resmi |
| Konteks     | Proposal dan prototipe Makassar Hackathon 2026                  |
| Platform    | Website responsif/PWA pelanggan dan dashboard web operator      |
| Sumber awal | `D:\Project\chatgpt.md`                                         |

## 1. Ringkasan produk

SwaCAM Air membantu pelanggan memfoto meter air, membaca angka meter menggunakan AI, memeriksa hasil pembacaan, dan mengirim laporan kepada petugas. Pelanggan memperoleh estimasi pemakaian serta tagihan, sementara petugas mendapat antrean verifikasi dengan foto, riwayat, dan penanda ketidakwajaran.

Produk tidak menggantikan otoritas PDAM dalam menetapkan tagihan. AI menghasilkan usulan pembacaan, pelanggan mengonfirmasi, dan petugas memvalidasi laporan. Seluruh nilai tagihan di MVP merupakan estimasi simulasi, bukan rekening resmi.

Untuk hackathon, produk berjalan sebagai website mandiri. Integrasi Lontara+ dan sistem PDAM hanya didemonstrasikan melalui adapter/mock API sampai akses serta spesifikasi resmi tersedia.

## 2. Masalah dan dasar kebutuhan

### Masalah yang dituju

- Pelanggan membutuhkan cara sederhana untuk mendokumentasikan angka meter dan melihat estimasi pemakaian sebelum menerima tagihan resmi.
- Petugas membutuhkan bukti foto, histori, dan prioritas pemeriksaan untuk meninjau laporan pelanggan.
- Proses pencatatan membutuhkan jejak perubahan agar koreksi angka dan keputusan verifikasi dapat ditelusuri.

### Status bukti

Dokumen sumber memuat klaim jumlah pelanggan, kondisi meter, temuan FGD, penurunan laba, dan ketentuan hackathon. Klaim tersebut **belum diverifikasi ulang** dalam PRD ini dan tidak boleh ditampilkan sebagai fakta terkonfirmasi di produk atau materi publik tanpa pemeriksaan sumber asli.

FGD yang dirujuk menunjukkan kebutuhan layanan PDAM digital secara umum, bukan bukti langsung bahwa warga menginginkan pencatatan meter mandiri. Hubungan kebutuhan dan solusi masih perlu divalidasi melalui wawancara pelanggan serta petugas.

### Batas masalah

- Foto meter tidak membuktikan kondisi fisik meter sehat atau angka pemakaian sepenuhnya benar.
- Anomali konsumsi bukan diagnosis kebocoran, kecurangan, maupun kerusakan meter.
- Penurunan laba PDAM tidak boleh diklaim disebabkan kesalahan pencatatan tanpa bukti tambahan.

## 3. Tujuan dan non-tujuan

### Tujuan MVP

1. Mendemonstrasikan alur pelanggan dari login hingga laporan meter terkirim.
2. Membaca angka meter dari foto melalui Gemini API dengan fallback input manual.
3. Menghitung konsumsi dan estimasi biaya menggunakan konfigurasi tarif simulasi yang transparan.
4. Memungkinkan operator meninjau, mengoreksi, menyetujui, atau menolak laporan dengan alasan.
5. Menyimpan histori pembacaan, foto, keputusan, dan audit perubahan.
6. Mendemonstrasikan pemisahan akses pelanggan dan operator.

### Di luar MVP

- Aplikasi native Android/iOS dan publikasi ke app store.
- Pembayaran, penerbitan rekening resmi, dan perubahan data billing PDAM.
- Integrasi produksi atau penggunaan identitas visual resmi Lontara+ tanpa izin.
- Penggantian meter, sensor IoT, pemantauan aliran real-time, dan diagnosis kebocoran.
- Model AI yang dilatih khusus, jaminan anti-kecurangan, dan validasi lokasi pelanggan.
- Pelaporan offline dengan sinkronisasi otomatis, push notification, serta pengaduan terintegrasi.
- Peluncuran langsung kepada 500 pelanggan tanpa persetujuan dan kesiapan operasional.

## 4. Pengguna dan hak akses

| Peran         | Kebutuhan                                  | Akses                                                             |
| ------------- | ------------------------------------------ | ----------------------------------------------------------------- |
| Pelanggan     | Catat meter, lihat estimasi, pantau status | Hanya akun, sambungan, foto, dan laporan miliknya                 |
| Operator PDAM | Periksa bukti dan putuskan laporan         | Laporan dalam cakupan penugasannya; MVP memakai satu cakupan demo |

Peran operator ditetapkan melalui seed/admin backend, bukan pilihan di formulir registrasi. Pada MVP, satu akun pelanggan memiliki satu sambungan demo yang telah ditautkan. Memasukkan nomor pelanggan saja tidak memberikan akses ke sambungan lain.

Validasi kepemilikan sambungan nyata, organisasi operator, serta prosedur pemulihan akses memerlukan kesepakatan dengan PDAM sebelum pilot.

## 5. Bentuk produk dan navigasi

### Website pelanggan — mobile-first

- **Masuk:** autentikasi dan informasi penggunaan data demo.
- **Beranda:** sambungan aktif, stand terakhir terverifikasi, periode pencatatan, dan tombol Catat Meter.
- **Catat meter:** panduan foto, kamera/upload, pratinjau, dan proses AI.
- **Konfirmasi:** angka hasil AI, koreksi manual, konsumsi, estimasi, dan kirim.
- **Riwayat:** daftar laporan, status, dan akses detail.
- **Detail laporan:** foto, angka, perubahan operator, alasan keputusan, dan estimasi terbaru.
- **Profil:** identitas akun, sambungan demo, dan keluar.

### Dashboard operator — desktop-first, tetap responsif

- **Ringkasan:** jumlah laporan per status dan jumlah laporan berpenanda.
- **Antrean laporan:** pencarian nomor pelanggan, filter periode/status/penanda, dan pagination.
- **Detail verifikasi:** foto yang dapat diperbesar, angka asli dan koreksi, histori konsumsi, alasan penanda, serta tindakan keputusan.

Pelanggan menggunakan Inertia.js + React, sedangkan operator menggunakan panel Filament di `/operator`. Keduanya berjalan dalam satu aplikasi Laravel dengan model data, session authentication, aturan bisnis, dan policies yang sama. Mengubah URL tidak boleh melewati pemeriksaan hak akses; actions Livewire wajib melakukan otorisasi ulang di server.

## 6. Alur utama

### Pelanggan mengirim laporan

1. Masuk menggunakan akun demo yang sudah ditautkan ke sambungan.
2. Beranda menampilkan periode yang terbuka serta stand sebelumnya yang terverifikasi.
3. Pelanggan membaca panduan, kemudian mengambil atau mengunggah foto meter.
4. Sistem memvalidasi berkas dan menyimpan foto secara privat.
5. Backend meminta Gemini membaca register konsumsi meter.
6. Hasil ditampilkan sebagai **usulan AI**, bukan angka yang pasti benar.
7. Pelanggan memeriksa dan dapat mengoreksi angka; hasil AI awal tetap disimpan.
8. Sistem menghitung konsumsi dan estimasi berdasarkan angka yang dikonfirmasi.
9. Pelanggan menyetujui pengiriman bukti, kemudian mengirim laporan.
10. Sistem membuat laporan berstatus `submitted` dan menampilkan nomor serta detailnya.

### Operator memverifikasi

1. Operator membuka antrean dan memfilter laporan berpenanda.
2. Operator membandingkan foto, angka pelanggan, hasil AI, dan histori.
3. Operator menyetujui angka, mengoreksi lalu menyetujui, atau menolak laporan.
4. Koreksi dan penolakan wajib disertai alasan.
5. Sistem menyimpan keputusan secara atomik, memperbarui estimasi bila diperlukan, dan menulis audit log.
6. Pelanggan melihat hasil keputusan pada detail laporan.

Laporan disetujui tidak menghasilkan tagihan resmi dan tidak otomatis dikirim ke sistem produksi PDAM.

## 7. Kebutuhan fungsional dan acceptance criteria

Prioritas **P0** wajib untuk demo end-to-end. **P1** dikerjakan setelah P0 stabil; **P2** untuk pengembangan berikutnya.

| ID    | Prioritas | Kebutuhan                 | Acceptance criteria                                                                                                                                                |
| ----- | --------- | ------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| FR-01 | P0        | Autentikasi dan otorisasi | Akun pelanggan hanya dapat membaca/menulis data miliknya; akun non-operator ditolak saat memanggil endpoint verifikasi                                             |
| FR-02 | P0        | Ringkasan sambungan       | Beranda menampilkan nomor pelanggan yang dimasking, periode aktif, dan stand sebelumnya terverifikasi                                                              |
| FR-03 | P0        | Kamera dan upload         | Pengguna dapat mengambil foto pada perangkat yang mendukung atau memilih berkas; penolakan izin kamera menyediakan fallback upload                                 |
| FR-04 | P0        | Validasi foto             | Hanya JPEG, PNG, dan WebP hingga 10 MB diterima; backend memeriksa tipe aktual, dapat mendekode gambar, dan menolak berkas tidak valid                             |
| FR-05 | P0        | Ekstraksi AI              | Backend mengembalikan angka register hitam/integer atau `unreadable`; digit desimal merah tidak dianggap konsumsi m³ utuh; respons AI divalidasi sebelum digunakan |
| FR-06 | P0        | Konfirmasi dan fallback   | Pengguna wajib memeriksa hasil; dapat mengoreksi atau memasukkan angka manual saat AI gagal; foto tetap wajib dan sumber angka ditampilkan                         |
| FR-07 | P0        | Konsumsi dan estimasi     | Selisih dihitung dari stand terverifikasi; rincian asumsi tarif dan label simulasi tampil sebelum kirim; angka di bawah stand sebelumnya diblokir                  |
| FR-08 | P0        | Kirim laporan             | Laporan hanya dibuat pada periode terbuka; double-click/retry tidak membuat duplikat; periode dengan laporan aktif menolak pengiriman kedua                        |
| FR-09 | P0        | Riwayat dan detail        | Pelanggan melihat laporannya sendiri, foto, status, angka, estimasi, dan alasan keputusan operator                                                                 |
| FR-10 | P0        | Antrean operator          | Operator melihat daftar berpaginasi dengan filter periode, status, penanda, dan pencarian nomor pelanggan                                                          |
| FR-11 | P0        | Keputusan operator        | Persetujuan/penolakan tersimpan bersama actor dan waktu; koreksi/penolakan tanpa alasan ditolak; keputusan atas versi kedaluwarsa menghasilkan konflik             |
| FR-12 | P0        | Audit log                 | Pengiriman, koreksi, dan keputusan mencatat actor, waktu server, nilai sebelum/sesudah, dan alasan; pengguna tidak dapat mengedit log                              |
| FR-13 | P0        | Penanda berbasis aturan   | Laporan konsumsi tinggi diberi alasan dan baseline yang terlihat; histori tidak cukup tidak menghasilkan klaim anomali                                             |
| FR-14 | P0        | Mode demo eksplisit       | Akun, foto, tarif, grafik, dan integrasi simulasi diberi label; tidak ada klaim koneksi resmi ke PDAM/Lontara+                                                     |
| FR-15 | P1        | Visualisasi konsumsi      | Grafik menampilkan hingga enam periode terverifikasi dan tabel teks alternatif; periode tanpa data tidak dianggap nol                                              |
| FR-16 | P1        | PWA installable           | Manifest, ikon, HTTPS, dan app shell tersedia; pemasangan mengikuti dukungan browser; data privat dan respons API tidak di-cache service worker                    |
| FR-17 | P1        | Adapter integrasi demo    | Endpoint mock menunjukkan payload dan acknowledgment berlabel simulasi; tidak menggunakan URL atau kredensial produksi                                             |
| FR-18 | P2        | Pengingat dan pengaduan   | Dirancang setelah validasi kebutuhan, kanal resmi, serta persetujuan pemrosesan data                                                                               |

## 8. Aturan bisnis

### 8.1 Stand meter dan periode

- Unit MVP adalah m³ utuh dengan register integer; meter dengan konfigurasi lain tidak didukung sampai tervalidasi.
- Nilai harus bilangan bulat nonnegatif dalam kapasitas digit meter yang dikonfigurasi pada sambungan; nol di depan dipertahankan pada tampilan.
- Periode ditentukan server menggunakan zona waktu `Asia/Makassar`; batas buka/tutup dapat dikonfigurasi.
- Stand sebelumnya berasal dari pembacaan terverifikasi terakhir, bukan laporan yang masih menunggu atau ditolak.
- Satu sambungan hanya memiliki satu laporan aktif (`submitted` atau `approved`) per periode.
- Laporan terkirim tidak dapat diedit pelanggan. Laporan ditolak dapat diganti selama periode masih terbuka, sebagai laporan baru yang menautkan laporan lama.
- Pergantian meter, rollover register, dan stand lebih kecil dari sebelumnya diarahkan ke petugas; tidak dipaksakan menjadi konsumsi nol.
- Tanpa baseline terverifikasi, MVP tidak menerima pengiriman dan meminta pengguna menghubungi petugas. Semua sambungan demo disiapkan dengan baseline.

### 8.2 Estimasi tagihan

```text
Pemakaian = stand yang dikonfirmasi − stand sebelumnya terverifikasi
Estimasi biaya air = jumlah(pemakaian pada setiap blok × tarif blok)
Estimasi total = estimasi biaya air + komponen tetap simulasi
```

- Konfigurasi menyimpan golongan, batas blok, harga, komponen tetap, versi, dan masa berlaku.
- Tarif demo menggunakan konfigurasi eksplisit, misalnya satu blok Rp5.000/m³ tanpa biaya tetap. Ini **bukan tarif resmi PDAM Makassar**.
- Contoh: stand 001250 → 001275 menghasilkan 25 m³ dan estimasi simulasi Rp125.000.
- Jika konfigurasi tarif tidak tersedia, tampilkan konsumsi dan “Estimasi biaya belum tersedia”; jangan mengarang nilai atau menampilkan Rp0.
- Simpan snapshot tarif dan baseline agar estimasi historis dapat direproduksi.
- Koreksi operator menghitung ulang estimasi, menyimpan nilai awal, dan menampilkan perubahan kepada pelanggan.
- Tagihan resmi tetap mengikuti keputusan serta sistem PDAM; penggantian tarif demo memerlukan verifikasi tarif resmi dan pengujian per golongan.

### 8.3 Penanda ketidakwajaran

MVP memakai aturan sederhana, bukan model prediksi kebocoran:

- Dengan minimal tiga periode konsumsi terverifikasi yang sebanding, tandai jika konsumsi sekarang > 2× median tiga periode tersebut dan kenaikannya minimal 10 m³.
- Ambang di atas adalah asumsi demo yang dapat dikonfigurasi, bukan standar PDAM.
- Baseline nol, periode tidak sebanding, atau histori kurang dari tiga periode menghasilkan status “Analisis belum tersedia”, bukan kesimpulan normal.
- Input manual atau koreksi terhadap hasil AI diberi penanda sumber angka untuk membantu pemeriksaan, bukan tuduhan manipulasi.
- AI yang gagal membaca foto memberikan `unreadable`; jangan memakai confidence yang dikarang atau menganggap self-reported confidence model sebagai probabilitas terkalibrasi.
- Penanda adalah atribut laporan, bukan status workflow. Laporan berpenanda tetap bisa disetujui setelah diperiksa.

### 8.4 Status laporan

| Status      | Makna                         | Transisi                                                          |
| ----------- | ----------------------------- | ----------------------------------------------------------------- |
| `submitted` | Terkirim, menunggu verifikasi | `approved` atau `rejected` oleh operator                          |
| `approved`  | Pembacaan disetujui operator  | Terminal pada MVP                                                 |
| `rejected`  | Ditolak dengan alasan         | Terminal; pelanggan dapat membuat pengganti sesuai aturan periode |

Draft hanya hidup dalam sesi formulir; bukan laporan resmi. Jika koneksi putus sebelum pengiriman, pengguna mendapat status gagal/belum terkirim dan dapat mencoba lagi. Tidak ada janji autosave atau offline sync.

## 9. Data dan arsitektur

### Stack yang ditetapkan

- **Backend Framework:** Laravel 13 dengan PHP 8.5+.
- **Customer Frontend:** Inertia.js 3 + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui, dengan build Vite.
- **Operator Dashboard:** Filament 5 dengan Livewire 4.
- **Database utama:** MySQL dengan InnoDB untuk transaksi, foreign key, dan constraint integritas.
- **Queue, Cache, Session:** Redis melalui fasilitas bawaan Laravel; database MySQL tetap sumber kebenaran laporan dan audit.
- **Authentication:** session authentication Laravel dengan cookie HttpOnly/Secure dan proteksi CSRF; gunakan starter kit React resmi Laravel/Fortify yang kompatibel. Akun demo disiapkan melalui seeder.
- **Berkas:** Laravel Filesystem pada private local disk; foto hanya disajikan lewat route yang memeriksa autentikasi dan policy, bukan melalui public storage symlink.
- **AI:** Laravel AI SDK (`laravel/ai`) dengan provider Gemini untuk vision/OCR dan structured output di backend; versi model ditentukan setelah uji ketersediaan dan kualitas gambar meter.
- **Hosting:** Hostinger VPS dengan HTTPS, PHP-FPM, web server, MySQL, Redis, queue worker terkelola, dan scheduler Laravel. Paket shared hosting tidak diasumsikan mendukung kebutuhan ini.

Versi di atas merupakan target yang diminta. Ketersediaan rilis, constraint Composer/npm, kompatibilitas starter kit/Filament/Livewire/Inertia, serta dukungan runtime Hostinger harus diverifikasi sebelum bootstrap. Jangan menurunkan versi diam-diam bila ada konflik; konfirmasikan perubahan kepada tim.

### Aturan pemilihan paket — strict guidelines

1. **First-party open-source first:** selalu prioritaskan fitur bawaan dan paket resmi Laravel berlisensi open-source MIT untuk kebutuhan standar. Periksa asal paket, lisensi, dan kompatibilitas versi sebelum memasangnya.
2. **Larangan produk komersial:** jangan menyarankan, menginstal, atau mengonfigurasi Laravel Nova, Spark, Nightwatch, Forge, Vapor, Envoyer, atau produk komersial Laravel lainnya kecuali diminta secara eksplisit. Deployment Hostinger dilakukan tanpa ketergantungan pada produk tersebut.
3. **Pengecualian admin panel:** gunakan **Filament 5** open-source sebagai dashboard operator/admin, bukan Nova. Stack frontend yang telah ditetapkan tetap digunakan; dependensi pihak lain tidak boleh disebut sebagai first-party Laravel tanpa verifikasi.
4. **Sesuai kebutuhan, bukan instal semua:** peta paket berikut adalah aturan pemilihan saat fiturnya dibangun, bukan perluasan scope MVP. Jangan menambah fitur hanya untuk memakai suatu paket.
5. Gunakan Eloquent, migrations, factories/seeders, Form Requests, Gates/Policies, Filesystem, Queue, Cache, Session, Rate Limiter, dan Scheduler bawaan Laravel. Dua peran MVP cukup memakai atribut role dan policies; audit memakai tabel aplikasi dalam transaksi yang sama, tanpa paket RBAC/audit tambahan.

### Peta penggunaan paket open-source resmi Laravel

| Kategori            | Kebutuhan                                                    | Paket/pilihan                                                     | Penerapan pada SwaCAM Air                                                                                                                     |
| ------------------- | ------------------------------------------------------------ | ----------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| Auth & starter kit  | Web auth dan 2FA                                             | Official React Starter Kit + Laravel Fortify                      | Fondasi auth pelanggan/operator; jangan membuat auth paralel. Aktifkan 2FA ketika masuk scope keamanan yang disepakati                        |
| Auth API/mobile     | SPA terpisah atau token API ringan                           | Laravel Sanctum; `php artisan install:api`                        | Belum diperlukan untuk Inertia same-origin berbasis session; gunakan bila API/mobile benar-benar dibangun                                     |
| OAuth               | Login Google/GitHub dan provider sosial                      | Laravel Socialite (`laravel/socialite`)                           | Hanya bila login sosial diminta; bukan fitur MVP saat ini                                                                                     |
| AI                  | LLM, vision/OCR, structured output, agent/embeddings         | Laravel AI SDK (`laravel/ai`)                                     | Gunakan untuk Gemini dan output pembacaan meter terstruktur; agent/embeddings tidak ditambahkan tanpa kebutuhan                               |
| Produktivitas agent | Konteks skema, log, dan dokumentasi versi proyek melalui MCP | Laravel Boost (`laravel/boost`, dev dependency)                   | Tooling pengembangan, bukan dependency runtime produksi; akses agent tetap mengikuti izin proyek                                              |
| Queue               | Pengelolaan dan monitoring background jobs Redis             | Laravel Horizon (`laravel/horizon`)                               | Gunakan bersama Redis queue untuk pekerjaan latar; dashboard hanya dapat diakses pihak berwenang                                              |
| Real-time           | WebSocket dan pembaruan status langsung                      | Laravel Reverb + Laravel Echo; `php artisan install:broadcasting` | Gunakan bila real-time dibutuhkan; tidak menambahkan layanan Pusher berbayar. Refresh biasa cukup untuk MVP                                   |
| Performa            | Throughput tinggi                                            | Laravel Octane (`laravel/octane`) dengan FrankenPHP               | Opsional setelah pengukuran; PHP-FPM tetap baseline MVP                                                                                       |
| Pencarian           | Full-text search pada Eloquent                               | Laravel Scout (`laravel/scout`)                                   | Dipakai bila full-text dibutuhkan; pencarian nomor pelanggan MVP cukup query MySQL berindeks                                                  |
| Validasi            | Validasi frontend real-time dari Form Requests               | Laravel Precognition                                              | Gunakan saat validasi real-time dibangun; validasi server tetap wajib pada submit                                                             |
| Feature flags       | Rollout bertahap/pilot                                       | Laravel Pennant (`laravel/pennant`)                               | Gunakan bila pengaktifan fitur per kelompok pilot diperlukan                                                                                  |
| Debugging           | Inspeksi query, request, dan jobs lokal                      | Laravel Telescope (`laravel/telescope`)                           | Hanya environment local; jangan membuka data debugging ke publik                                                                              |
| Monitoring          | Kesehatan aplikasi/server dan query lambat, self-hosted      | Laravel Pulse (`laravel/pulse`)                                   | Gunakan saat monitoring dibutuhkan; dashboard berotorisasi dan resource VPS diperhitungkan                                                    |
| Kualitas            | Formatting dan automated testing                             | Laravel Pint (`./vendor/bin/pint`) + Pest atau PHPUnit            | Jalankan formatter dan suite test; pilih satu gaya test utama. Pest/PHPUnit adalah pilihan testing, bukan diklaim sebagai paket resmi Laravel |

Untuk fitur Gemini yang didukung `laravel/ai`, jangan menulis wrapper cURL/Guzzle atau integrasi HTTP paralel. Bila SDK belum mendukung kemampuan/provider/versi target, dokumentasikan gap dan konfirmasikan alternatif kepada tim sebelum memakai fallback; jangan beralih diam-diam.

### Instruksi eksekusi untuk agent

1. **Periksa `composer.json` terlebih dahulu**, lalu `composer.lock` dan `package.json` untuk mengetahui paket serta versi terpasang sebelum menambah dependency. Jika proyek belum di-bootstrap, nyatakan kondisi tersebut dan pilih starter kit resmi yang kompatibel.
2. Periksa dokumentasi resmi sesuai versi paket; pastikan lisensi, dukungan PHP/Laravel, provider AI, dan kompatibilitas stack. Boost digunakan untuk konteks proyek bila sudah tersedia; bukan alasan untuk melewati verifikasi.
3. Gunakan perintah instalasi dan publikasi resmi paket. Saat melakukan pemasangan, sertakan perintah yang dijalankan, misalnya `php artisan horizon:install`, `php artisan pulse:install`, atau `php artisan vendor:publish` dengan provider/tag sesuai dokumentasi. Jangan menebak nama command atau menjalankan publikasi seluruh vendor tanpa kebutuhan.
4. Konfigurasi deployment membaca `.env` melalui file dalam direktori `config/`; kode aplikasi memakai `config()`, bukan `env()` langsung di luar file konfigurasi. Catat nama variabel tanpa secret di `.env.example`, uji `config:cache`, dan jangan commit `.env`.
5. Pasang hanya paket yang diperlukan fitur aktif; Boost sebagai dev dependency, Telescope dibatasi local, serta dashboard Horizon/Pulse wajib memiliki otorisasi server.
6. Setelah perubahan dependency/config, jalankan Pint dan test yang relevan, periksa hasil build frontend, serta dokumentasikan setup worker/scheduler bila terpengaruh. Jangan menganggap paket berhasil dikonfigurasi hanya karena Composer selesai.

```text
Browser pelanggan                     Browser operator
Inertia 3 + React 19                   Filament 5 + Livewire 4
          └──────── HTTPS + session + CSRF ────────┘
                               ▼
                   Laravel 13 / PHP 8.5+
                     ├── Auth + Policies + Validation
                     ├── Shared tariff + anomaly + decision logic
                     ├── MySQL: laporan, histori, audit
                     ├── Redis: queue, cache, session
                     ├── Private filesystem: foto meter
                     ├── Laravel AI SDK → Gemini API
                     └── Adapter mock Lontara+/PDAM (P1)

             Hostinger VPS: web + worker + scheduler
```

Pembacaan AI MVP dapat menggunakan request backend langsung melalui Laravel AI SDK dengan timeout terbatas dan fallback manual; tidak menambah polling/job orchestration tanpa kebutuhan. Redis queue dikelola dengan Horizon untuk pekerjaan latar seperti pembersihan foto yatim/retensi. Jika OCR dipindah menjadi background job, gunakan queue yang sama dan tetapkan status proses/retry sebelum implementasi. Penulisan laporan, keputusan, dan audit wajib selesai dalam transaksi MySQL sebelum respons sukses, bukan ditunda ke queue.

Deployment harus mengelola Horizon dengan process supervisor, menjalankan scheduler setiap menit, melakukan graceful termination/restart Horizon setelah rilis sesuai dokumentasi, dan menyiapkan backup MySQL serta foto privat dengan uji restore. Redis tidak boleh terbuka ke internet; gunakan isolasi key/prefix antar-environment dan kebijakan eviction yang tidak membuang antrean/session aktif. Tetapkan kapasitas serta retensi failed jobs. Upload limit web server/PHP harus mengakomodasi batas foto 10 MB dan overhead request. Build frontend dapat dilakukan di CI/lokal, lalu aset hasil build di-deploy ke VPS.

### Entitas minimum

| Entitas          | Data utama                                                                                                                                                                                                                                             |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `users`          | ID, nama tampilan, email login, password hash, role, status akun                                                                                                                                                                                       |
| `connections`    | ID sambungan, owner user ID, nomor pelanggan demo, kapasitas digit, golongan, wilayah demo                                                                                                                                                             |
| `periods`        | ID periode, waktu buka/tutup, zona waktu                                                                                                                                                                                                               |
| `readings`       | Connection ID, period ID, baseline dan versinya, AI raw/proposed value, customer value, approved value, sumber input, status, versi, photo reference, tariff snapshot, estimasi awal/akhir, flags, waktu server, operator, alasan, replaced reading ID |
| `tariff_configs` | Versi, golongan, blok, harga, biaya tetap, masa berlaku, label simulasi                                                                                                                                                                                |
| `audit_events`   | Actor, action, reading ID, nilai sebelum/sesudah, alasan, timestamp, request ID                                                                                                                                                                        |

Foto tidak disimpan sebagai URL publik permanen. Riwayat terverifikasi berasal dari laporan `approved` atau seed yang ditandai sebagai data demo.

Gunakan foreign key dan indeks untuk relasi, pencarian, dan filter. Keunikan laporan aktif per sambungan/periode harus dijamin oleh constraint MySQL yang sesuai dengan aturan laporan pengganti, bukan pengecekan aplikasi saja. Pengiriman dan keputusan memakai transaksi, row locking/expected version, serta idempotency key yang tersimpan secara durable; Redis lock hanya pelengkap, bukan satu-satunya penjaga integritas. Logika bisnis dipakai bersama oleh controller pelanggan dan actions Filament, bukan diduplikasi dalam komponen UI.

### Kontrak operasi backend

Nama rute berikut adalah rancangan kontrak operasi, bukan kewajiban membangun API terpisah. Gunakan Laravel web routes/controllers dan Inertia untuk pelanggan, serta resources/actions Filament untuk operator. Route JSON hanya dibuat bila diperlukan upload/ekstraksi/preview; semuanya menggunakan session, CSRF, Form Requests, dan policies yang sama.

| Operasi                                | Tanggung jawab                                                                                 |
| -------------------------------------- | ---------------------------------------------------------------------------------------------- |
| `GET /me/connection`                   | Mengambil sambungan milik akun dan baseline                                                    |
| `POST /meter-photos`                   | Mengotorisasi serta memvalidasi upload, mengembalikan referensi foto                           |
| `POST /meter-extractions`              | Memeriksa kepemilikan foto, memanggil AI, mengembalikan `readable/unreadable` dan usulan angka |
| `POST /readings/preview`               | Menghitung konsumsi, estimasi, dan flags tanpa membuat laporan                                 |
| `POST /readings`                       | Validasi ulang server, transaksi keunikan periode, idempotency key, dan audit                  |
| `GET /readings` / `GET /readings/:id`  | Daftar/detail sesuai role dan kepemilikan                                                      |
| `POST /operator/readings/:id/decision` | Keputusan dengan expected version, approved value opsional, alasan, dan audit atomik           |

Server tidak mempercayai role, owner, estimasi, status, atau waktu yang dikirim client. Error memiliki kode stabil untuk akses ditolak, input invalid, periode tutup, konflik, batas permintaan, dan layanan AI tidak tersedia.

## 10. Persyaratan nonfungsional

### Pengalaman dan aksesibilitas

- Alur pelanggan usable pada lebar 360 px tanpa scroll horizontal; dashboard diuji pada 768 px dan 1280 px.
- Tombol sentuh utama minimal 44×44 px, label formulir eksplisit, fokus terlihat, dan alur dapat dioperasikan dengan keyboard.
- Kontras teks mengacu WCAG 2.2 AA; status tidak hanya dibedakan oleh warna.
- Bahasa Indonesia yang sederhana: gunakan “Angka meter”, “Pemakaian”, dan “Estimasi, bukan tagihan resmi”.
- Loading, kosong, error, izin ditolak, serta koneksi terputus memiliki pesan dan tindakan pemulihan yang jelas.
- Animasi nonesensial minimal dan menghormati reduced motion.

### Kinerja dan ketahanan

- Target uji: konten utama beranda tampil ≤3 detik pada perangkat/koneksi uji yang dicatat.
- Target AI: hasil ≤15 detik pada foto uji; timeout 30 detik lalu tawarkan retry atau input manual. Target bukan jaminan layanan eksternal.
- Pengiriman dan keputusan idempotent/transactional; request berulang tidak menggandakan laporan atau audit keputusan.
- AI gagal tidak memblokir input manual dengan foto dan penanda pemeriksaan.
- Jika backend gagal menyimpan laporan, jangan menampilkan keberhasilan.

### Keamanan dan privasi

- Tidak ada API key Gemini atau kredensial layanan di bundle browser maupun repository.
- Laravel policies dan akses panel Filament deny-by-default; pengujian mencakup route langsung, actions Livewire, dan unduhan foto milik akun lain. Query wajib dibatasi sesuai pengguna/cakupan operator.
- Cookie session menggunakan HttpOnly, Secure pada HTTPS, serta SameSite yang sesuai; login meregenerasi session dan logout menginvalidasi session serta token CSRF. Password disimpan menggunakan hashing Laravel, bukan enkripsi reversible.
- Endpoint upload/AI diberi rate limit per akun; usulan demo maksimal 10 ekstraksi per jam per akun, configurable.
- Respons AI diperlakukan sebagai data tidak tepercaya; divalidasi dengan schema, bukan dijalankan sebagai instruksi atau kode.
- Payload foto diproses secukupnya; metadata lokasi dibuang bila tidak diperlukan. Tidak meminta geolokasi pada MVP.
- Log teknis tidak memuat foto, token, atau identitas lengkap pelanggan.
- Pengguna diberi tahu bahwa foto dikirim ke layanan AI eksternal sebelum proses dimulai.
- Gunakan akun sintetis dan foto milik tim/berizin. Jangan memasukkan data pelanggan nyata ke layanan cloud sebelum otorisasi dan kebijakan disepakati.
- Usulan retensi demo: hapus data dan foto maksimal 30 hari setelah demo berakhir; penanggung jawab dan mekanisme penghapusan harus ditetapkan sebelum deployment. Retensi produksi belum ditentukan.

## 11. Data demo dan skenario presentasi

Siapkan dua akun pelanggan dan satu operator; seluruh akun menggunakan data sintetis. Seed minimal enam periode histori, konfigurasi tarif demo, dan laporan dengan variasi status.

### Skenario demo wajib

1. **Normal:** foto terbaca, 001250 → 001275, pemakaian 25 m³, estimasi simulasi Rp125.000, operator menyetujui.
2. **Konsumsi tinggi:** histori memenuhi syarat, laporan melampaui ambang, operator melihat alasan penanda dan melakukan pemeriksaan.
3. **Foto tidak terbaca:** AI memberi `unreadable`, pelanggan memasukkan angka manual, laporan ditandai untuk pemeriksaan.
4. **Koreksi operator:** operator mengoreksi angka dengan alasan; pelanggan melihat angka awal, hasil verifikasi, dan estimasi yang diperbarui.
5. **Akses terlarang:** pelanggan kedua tidak dapat membuka laporan/foto pelanggan pertama.

Fixture ekstraksi deterministik boleh digunakan untuk pengujian dan cadangan presentasi, tetapi harus diberi label **hasil simulasi AI**. Demo live Gemini dan fixture tidak boleh disamarkan satu sama lain.

## 12. Metrik keberhasilan

### Gate MVP sebelum presentasi

| Metrik                | Target dan metode                                                                                                                                                 |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Alur end-to-end       | Kelima skenario wajib lulus pada environment demo                                                                                                                 |
| Integritas angka      | Unit test selisih, blok tarif, biaya tetap, tarif hilang, dan koreksi operator lulus                                                                              |
| Isolasi akses         | Seluruh negative test pelanggan lintas akun, operator palsu, dan foto privat lulus                                                                                |
| Konsistensi transaksi | Uji duplicate submit dan keputusan operator bersamaan tidak menghasilkan data ganda/keputusan tertimpa                                                            |
| Usability awal        | Target ≥4 dari 5 pengguna uji menyelesaikan alur normal tanpa bantuan dalam ≤2 menit; waktu mulai saat membuka Catat Meter                                        |
| Kualitas AI           | Laporkan exact-match register integer pada minimal 30 foto berizin dengan label ground truth manual; laporkan foto tidak terbaca dan input manual secara terpisah |

Target awal AI ≥90% pada foto layak baca adalah hipotesis evaluasi, bukan hasil tercapai. Kriteria kelayakan foto ditetapkan sebelum pengujian; laporkan juga cakupan foto layak terhadap seluruh sampel agar kegagalan tidak disembunyikan.

### Target pilot setelah persetujuan PDAM

- Usulan cakupan 500 pelanggan, partisipasi aktif ≥50%, dan kepuasan ≥85%.
- Usulan pengurangan kunjungan rutin ≥20%, dengan baseline dan prosedur verifikasi yang disepakati PDAM.
- Tidak mengukur keberhasilan dari pengurangan kunjungan apabila tindakan tersebut bertentangan dengan SOP atau meningkatkan risiko penagihan.
- Seluruh angka pilot berasal dari usulan dokumen awal dan belum menjadi komitmen pelaksanaan.

## 13. Pengujian minimum

- **Unit:** parsing angka dan nol depan, batas digit, selisih, tarif satu/multi-blok, periode WITA, median/ambang, dan transisi status.
- **Integrasi:** Laravel feature tests untuk session auth, CSRF, policies, akses panel/actions Filament, foto privat, validasi upload, schema AI, timeout, pengiriman idempotent, serta audit atomik; manfaatkan fakes Laravel AI SDK dan Storage/Queue sesuai dokumentasi versi terpasang, tanpa memanggil provider AI berbayar dalam test otomatis.
- **End-to-end:** normal, AI gagal, kamera ditolak, tarif hilang, periode tutup, stand turun, laporan ditolak dan dikirim ulang, serta akses lintas akun.
- **Concurrency:** dua tab mengirim periode sama; dua operator memutuskan laporan sama; baseline berubah sebelum submit.
- **Infrastruktur:** uji transaksi/constraint/concurrency pada MySQL, bukan hanya SQLite; uji Redis queue/cache/session, worker restart, job retry/idempotency, retensi foto, dan restore backup pada staging Hostinger.
- **Perangkat:** Chrome Android dan desktop wajib; Safari iOS bila perangkat tersedia. Catat keterbatasan kamera dan PWA per browser.
- **Aksesibilitas:** keyboard, fokus, label, kontras, error terasosiasi ke field, dan pembesaran teks.

## 14. Tahapan pengerjaan

| Tahap             | Deliverable                                                                                             | Syarat selesai                                             |
| ----------------- | ------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| 1. Fondasi        | Laravel, auth session, policies, migrations/seeders MySQL, Redis, Inertia pelanggan, dan panel Filament | Dua pelanggan terisolasi dan operator terotorisasi         |
| 2. Alur pelanggan | Foto, backend Gemini, fallback, preview, dan submit                                                     | Laporan tersimpan end-to-end dengan estimasi simulasi      |
| 3. Alur operator  | Antrean, detail, keputusan, audit, dan histori                                                          | Keputusan terlihat di akun pelanggan dan konflik ditangani |
| 4. Hardening demo | Pengujian, penanda, error states, deploy HTTPS di Hostinger VPS, worker/scheduler, backup, README       | Seluruh gate P0 lulus                                      |
| 5. Peningkatan P1 | Grafik, PWA installable, mock integrasi                                                                 | Dikerjakan hanya setelah P0 stabil                         |

Pembagian pekerjaan mengikuti kapasitas tim: domain/validasi/presentasi, frontend/UX, dan backend/AI. Jumlah anggota serta peran final perlu dikonfirmasi; PRD tidak mengasumsikan tim pasti berisi dua atau tiga orang.

## 15. Risiko dan mitigasi

| Risiko                                               | Mitigasi                                                                                                                          |
| ---------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| AI salah membaca register atau digit desimal         | Panduan foto, konfirmasi pelanggan, validasi schema, dan verifikasi operator                                                      |
| Foto lama atau bukan meter terkait                   | Bukti foto dan audit membantu pemeriksaan, tetapi bukan jaminan autentisitas; kontrol tambahan menunggu pilot                     |
| Foto buram/gelap/refleksi                            | Panduan pengambilan ulang dan fallback manual berpenanda                                                                          |
| API AI kehabisan kuota atau tidak tersedia           | Rate limit, timeout, manual input, dan fixture cadangan berlabel                                                                  |
| Tarif resmi belum tersedia                           | Konfigurasi simulasi eksplisit; jangan mengklaim tagihan aktual                                                                   |
| Akses API PDAM/Lontara+ belum tersedia               | Adapter mock terpisah; tidak membuat klaim integrasi produksi                                                                     |
| Pengiriman bersamaan atau baseline berubah           | Transaksi server, expected version, idempotency key, dan re-preview saat konflik                                                  |
| Scope terlalu besar untuk hackathon                  | Selesaikan P0 dahulu; tunda grafik, pemasangan PWA, dan mock integrasi bila perlu                                                 |
| Kebocoran data pribadi                               | Data sintetis, foto privat, policies dan actions Filament teruji, serta kebijakan retensi                                         |
| Versi stack tidak kompatibel                         | Verifikasi constraint Composer/npm dan runtime PHP sebelum bootstrap; konfirmasikan penggantian versi, jangan downgrade diam-diam |
| Paket Hostinger tidak mendukung runtime/Redis/worker | Targetkan VPS; validasi resource, akses pengelolaan proses, backup, dan biaya sebelum deployment                                  |
| Persyaratan kompetisi berbeda dari dokumen awal      | Periksa pedoman resmi sebelum mengunci deliverable dan pemakaian teknologi                                                        |

## 16. Keputusan terbuka sebelum implementasi/pilot

1. Konfirmasi nama produk: **SwaCAM Air**; nama folder `swacam_pln` bukan penetapan domain listrik.
2. Verifikasi pedoman, tenggat, persyaratan teknologi Google/Antigravity, dan sumber Open Data/API yang benar-benar relevan. Gemini tetap menjadi teknologi Google pada stack ini; pemakaiannya sendiri tidak otomatis memenuhi syarat Open Data/API layanan publik bila memang diwajibkan.
3. Konfirmasi jumlah anggota, pembagian peran, serta waktu implementasi yang tersedia.
4. Tentukan jenis meter yang didukung, kapasitas digit, contoh foto berizin, dan prosedur ground truth.
5. Validasi tarif resmi, periode pencatatan, SOP koreksi, dan otoritas persetujuan sebelum penggunaan nyata.
6. Sepakati identitas pelanggan, pembuktian kepemilikan sambungan, scope operator, serta penanganan meter berganti/rollover untuk pilot.
7. Konfirmasi akses API dan kontrak integrasi; nama sistem PDAM dalam dokumen awal belum menjadi spesifikasi teknis terverifikasi.
8. Tetapkan pemilik akun Hostinger/Gemini, paket VPS dan resource, dukungan PHP 8.5+, kompatibilitas versi stack, anggaran/kuota, pemrosesan foto oleh AI, retensi, backup, serta prosedur penghapusan.

## 17. Definition of Done

MVP siap didemonstrasikan ketika seluruh P0 telah lulus acceptance criteria, lima skenario demo berjalan, hak akses teruji, tidak ada secret di client/repository, dan semua data/estimasi/integrasi simulasi diberi label yang jelas.

Repository harus memuat README untuk setup, environment variable tanpa nilai rahasia, seed demo, cara menjalankan pengujian, batasan AI, dan langkah deployment. Hasil pengujian serta keterbatasan yang belum terselesaikan dicatat apa adanya; status “siap demo” tidak berarti siap produksi.
