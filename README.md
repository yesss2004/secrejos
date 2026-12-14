# e-Secretariat

> Platform digital sekretariat untuk mengelola **laporan**, **persuratan & arsip**, **pengguna**, dan **jejak aktivitas** dalam satu tempat.

Aplikasi ini dibuat sebagai solusi terintegrasi bagi sekretariat organisasi/instansi: alur kerja laporan dengan persetujuan berjenjang, pencatatan surat masuk dan keluar, arsip digital dengan unggah berkas, pencarian global, ekspor data, serta tampilan siap cetak.

---

## ✨ Fitur Utama

### 📊 Dashboard Analitik
- Ringkasan total laporan, laporan menunggu review, surat baru, dan surat bulan ini.
- Grafik tren laporan & surat 12 bulan (SVG interaktif, tanpa library eksternal).
- Distribusi status laporan (disetujui, menunggu, ditolak).
- Daftar laporan terbaru, surat terbaru, dan aktivitas terakhir.

### 📄 Manajemen Laporan
- Buat, ubah, tinjau, dan hapus laporan bulanan/tahunan.
- Alur persetujuan: `Menunggu Review` → `Disetujui` / `Ditolak`.
- Catatan review wajib diisi saat menolak laporan.
- Unggah hingga 5 lampiran (PDF, DOC/DOCX, XLS/XLSX, JPG, PNG) dengan pratinjau file.
- Halaman cetak laporan siap tanda tangan (print-friendly).
- Ekspor daftar laporan ke CSV (mendukung filter aktif).

### 📬 Persuratan & Arsip
- Pencatatan surat masuk dan surat keluar.
- Nomor surat otomatis dengan format sekretariat.
- Klasifikasi surat: Undangan, Nota Dinas, Surat Tugas, Surat Edaran, dan lainnya.
- Status tindak lanjut: `Baru` → `Diproses` → `Selesai` → `Diarsipkan`.
- Unggah dan unduh berkas surat digital.
- Pencarian berdasarkan nomor, judul, pengirim/penerima, dan klasifikasi.
- Ekspor arsip surat ke CSV.

### 🧰 Pengelolaan Aset
- Riwayat aset kendaraan, pemeliharaan AC, dan pemeliharaan pompa air.
- Kendaraan memiliki kategori pemeliharaan, BBM, dan pajak dengan jenis R2, R3, dan R6.
- Pencatatan BBM beberapa transaksi sekaligus dalam satu bulan dengan rekap bulanan/tahunan; total biaya dihitung dari liter × harga per liter.
- Ekspor daftar aset sebagai workbook Excel (.xlsx), pilih kendaraan tertentu untuk dicetak, atau cetak seluruh data.

### 🔍 Pencarian Global
- Satu kotak pencarian untuk laporan dan surat.
- Mencari judul, isi laporan, nomor surat, pengirim/penerima, dan keterangan.
- Pintasan keyboard `/` untuk fokus ke kolom pencarian.

### 👥 Manajemen Pengguna (Admin)
- Tambah, ubah, aktifkan/nonaktifkan, dan hapus pengguna.
- Peran `Admin`, `Operator Subbagian`, `Verifikator/PPK`, dan `Pimpinan/Sekretaris`.
- Operator menginput data dan mengunggah SPJ; verifikator memeriksa laporan dan status kendala; pimpinan hanya melihat dashboard dan laporan.
- Proteksi: admin tidak dapat menonaktifkan akun sendiri dan akun yang memiliki riwayat data tidak dapat dihapus (dapat dinonaktifkan).

### 🕘 Riwayat Aktivitas
- Audit trail otomatis untuk login, pembuatan/perubahan/penghapusan data, persetujuan, ekspor, dan unduhan.
- Filter berdasarkan jenis aktivitas dan kata kunci.

### 🎨 Antarmuka
- Desain modern dengan Tailwind CSS v4, font Plus Jakarta Sans.
- Responsif untuk desktop, tablet, dan ponsel.
- Sidebar, dropdown, toast, modal konfirmasi, dan animasi halus tanpa framework JS tambahan.
- Komponen Blade reusable: ikon SVG, avatar, badge status, page header, empty state.

---

## 🧰 Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2 |
| Database | MySQL / MariaDB / PostgreSQL |
| Frontend | Blade, Tailwind CSS v4, Vite 7, JavaScript vanilla |
| Autentikasi | Laravel Auth + middleware peran |
| Pengujian | PHPUnit / Laravel Test (SQLite in-memory) |

---

## 🔐 Akun Awal

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@sekretariat.go.id` | `sekretariat2026` |

Admin dapat membuat akun Operator, Verifikator, dan Pimpinan melalui menu **Manajemen Pengguna**. Semua akun aktif dapat masuk; akses fitur dibatasi berdasarkan peran. Ganti kata sandi awal sebelum aplikasi digunakan bersama.

---

## 🚀 Cara Menjalankan

### Prasyarat
- PHP **8.2+** dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `zip`
- Composer 2
- Node.js **20+** dan npm
- MySQL/MariaDB (XAMPP, Laragon, MySQL Server, dsb.)

### Langkah Instalasi

```bash
# 1. Install dependensi backend
composer install

# 2. Salin konfigurasi lingkungan
cp .env.example .env        # Windows: copy .env.example .env

# 3. Buat application key
php artisan key:generate

# 4. Sesuaikan koneksi database pada .env
#    DB_DATABASE=db_secretariat
#    DB_USERNAME=root
#    DB_PASSWORD=

# 5. Buat database kosong bernama db_secretariat
#    (phpMyAdmin / MySQL CLI / Laragon)

# 6. Jalankan migrasi + data demo
php artisan migrate:fresh --seed

# 7. Hubungkan penyimpanan publik (untuk lampiran)
php artisan storage:link

# 8. Install & build aset frontend
npm install
npm run build

# 9. Jalankan server
php artisan serve
```

Buka **http://localhost:8000** lalu masuk dengan akun demo di atas.

### Mode Pengembangan (opsional)

```bash
npm run dev
php artisan serve
```

### Localhost dengan database Neon yang sama seperti Vercel (Windows)

Di `.env` lokal, atur `DB_CONNECTION=pgsql`, `DB_PORT=5432`, dan `DB_URL` ke connection string Neon yang sama dengan `DATABASE_URL_UNPOOLED` di Vercel. Jangan commit atau membagikan connection string; `.env` lokal diabaikan Git.

PHP Windows dari XAMPP dapat memakai `libpq` lama yang belum mendukung SNI. Untuk kasus ini, Neon memerlukan ID endpoint diteruskan ke PHP sebelum prosesnya dimulai, jadi jangan gunakan `php artisan serve` langsung untuk koneksi Neon. Jalankan server melalui PowerShell; skrip ini mengatur endpoint dan memuat ekstensi PostgreSQL jika belum aktif:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\serve-shared-db.ps1
```

Buka **http://localhost:8000**. Skrip ini mengatur endpoint hanya untuk server proyek tersebut dan memuat ekstensi `pdo_pgsql`; tidak mengubah environment variable Windows. Jika port 8000 masih dipakai server lama, hentikan server itu dengan `Ctrl+C` sebelum menjalankan skrip. Jangan jalankan `migrate:fresh` pada database bersama karena perintah itu menghapus data.

Setelah mengambil pembaruan aplikasi yang menambah kolom harga per liter BBM, jalankan `php artisan migrate` agar skema database lokal ikut diperbarui. Perintah ini menerapkan migrasi yang belum dijalankan tanpa menghapus data.

### Deploy ke Vercel

Aplikasi Laravel tidak bisa di-deploy sebagai static site. Repository ini sudah menyediakan `Dockerfile`, `Caddyfile`, dan `vercel.json` (FrankenPHP + container service), jadi cukup import repository ke Vercel dengan pengaturan default — **jangan** mengubah *Output Directory* ke `dist` atau `public/build`.

Container Vercel menggunakan filesystem read-only. Image sudah mengarahkan cache Blade dan data runtime Caddy ke `/tmp`, jadi halaman tetap bisa dirender tanpa menulis ke filesystem aplikasi.

Sebelum deploy, siapkan environment variable berikut di Vercel (Project Settings → Environment Variables):

| Variable | Contoh / Catatan |
|---|---|
| `APP_KEY` | Disarankan diisi dengan nilai tetap dari `php artisan key:generate --show`. Jika kosong, image akan membuat key otomatis (cookie user akan reset tiap rebuild image) |
| `APP_URL` | `https://nama-project.vercel.app` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `LOG_CHANNEL` | `stderr` ( agar log masuk ke Vercel Runtime Logs ) |
| `DB_CONNECTION` | `pgsql` (PostgreSQL/Neon) atau `mysql` jika memakai MySQL eksternal; default produksi adalah `pgsql` |
| `DB_URL` / `DATABASE_URL_UNPOOLED` | Connection string database. Jika memakai integrasi Neon di Vercel, `DATABASE_URL_UNPOOLED` sudah diisi otomatis |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Alternatif jika tidak memakai connection string |
| `ATTACHMENTS_DISK` | Isi `s3` agar lampiran laporan dan surat disimpan di object storage |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` | Kredensial akses bucket; simpan hanya sebagai environment variables Vercel |
| `AWS_DEFAULT_REGION`, `AWS_BUCKET` | Region dan nama bucket S3-compatible |
| `AWS_ENDPOINT` | Endpoint provider S3-compatible; kosongkan untuk AWS S3 |
| `AWS_USE_PATH_STYLE_ENDPOINT` | `true` jika diwajibkan oleh provider object storage |
| `SESSION_DRIVER` | `cookie` (default image, tidak butuh storage/database) |
| `CACHE_STORE` | `array` |
| `QUEUE_CONNECTION` | `sync` |

Cara paling cepat: buka **Vercel Dashboard → Storage/Marketplace → Neon**, buat database gratis, lalu hubungkan ke project. Image sudah menyertakan ekstensi `pdo_mysql` dan `pdo_pgsql`, jadi cukup set `DB_CONNECTION=pgsql` (connection string Neon terbaca otomatis dari `DATABASE_URL_UNPOOLED`).

Container menjalankan `php artisan migrate --force` dan `php artisan db:seed --force` otomatis setiap kali start, jadi tabel dan akun admin (`admin@sekretariat.go.id` / `sekretariat2026`) tersedia tanpa perintah manual. Jika ingin menjalankannya manual dari lokal:

```bash
vercel env pull .env.production
php artisan migrate --force --seed --env=production
```

#### Backup database dan penyimpanan lampiran

Container Vercel bersifat stateless. Karena itu, jangan gunakan disk lokal untuk data produksi.

1. **Database:** hubungkan database terkelola seperti Neon, lalu aktifkan backup otomatis atau point-in-time recovery dari dashboard penyedia database. Atur retensi sesuai kebutuhan dan paket layanan; fitur backup database dikelola penyedia, bukan dijalankan oleh aplikasi ini. Uji pemulihan secara berkala.
2. **Lampiran:** buat bucket S3-compatible yang privat, lalu isi environment variables di atas dengan kredensial berizin minimum. `ATTACHMENTS_DISK=s3` mengarahkan unggahan, unduhan, dan penghapusan lampiran laporan maupun surat ke bucket tersebut. File tetap diunduh melalui aplikasi, bukan lewat URL publik bucket.
3. **Backup lampiran:** aktifkan versioning/retensi atau replikasi bucket di penyedia object storage. Backup database tidak mencakup berkas lampiran.

Jika sudah ada lampiran di `storage/app/public`, salin seluruh isinya ke bucket dengan struktur folder yang sama **sebelum** mengganti `ATTACHMENTS_DISK` ke `s3`; jangan hapus salinan lokal sampai berhasil diverifikasi. Simpan kredensial hanya di pengaturan Environment Variables Vercel, jangan di Git.

### Menjalankan Pengujian

```bash
php artisan test
```

Pengujian mencakup autentikasi, pembuatan & validasi laporan, alur persetujuan, hak akses staf/admin, pembuatan surat, perubahan status surat, serta manajemen pengguna.

---

## 🗂️ Struktur Penting

```
app/
├── Http/
│   ├── Controllers/       # Auth, Dashboard, Report, Letter, User, Profile, Search, Activity
│   └── Middleware/        # EnsureUserIsAdmin
├── Models/                # User, Report, ReportAttachment, Letter, Activity
├── Policies/              # ReportPolicy, UserPolicy
└── Support/               # ActivityLogger

resources/
├── css/app.css            # Design system Tailwind
├── js/app.js              # Interaksi UI (sidebar, dropdown, upload, dsb.)
└── views/
    ├── auth/              # Login & registrasi
    ├── layouts/           # Shell aplikasi
    ├── dashboard.blade.php
    ├── reports/           # Index, form, detail, cetak
    ├── letters/           # Index, form, detail
    ├── users/             # Manajemen pengguna (admin)
    ├── profile/           # Profil & keamanan akun
    ├── activities/        # Audit trail
    ├── search/            # Pencarian global
    └── components/        # Komponen Blade reusable

database/
├── migrations/            # Skema users, reports, letters, activities, dll.
└── seeders/               # Data demo realistis + PDF contoh
```

---

## 🔄 Alur Kerja Singkat

1. **Staf** membuat laporan → status otomatis `Menunggu Review`.
2. **Administrator** membuka detail laporan → menyetujui atau menolak dengan catatan.
3. Laporan yang disetujui dapat dicetak atau diekspor.
4. Surat masuk/keluar dicatat, diberi klasifikasi, dan status tindak lanjut diperbarui hingga `Selesai`/`Diarsipkan`.
5. Semua aktivitas penting tercatat otomatis pada **Riwayat Aktivitas**.

---

## 🛡️ Catatan Keamanan

- Kata sandi di-hash dengan bcrypt.
- CSRF protection aktif pada seluruh form.
- Otorisasi berbasis policy + middleware peran.
- Validasi unggahan berkas: tipe MIME dan ukuran maksimal 10 MB per file.
- Akun nonaktif tidak dapat login.

---

## 📋 Checklist Demo Lomba

- [x] Login admin & staf (termasuk tombol demo)
- [x] Dashboard dengan statistik dan grafik
- [x] CRUD laporan + unggah lampiran + cetak
- [x] Persetujuan/penolakan laporan oleh admin
- [x] CRUD surat + unduh berkas + ubah status
- [x] Pencarian global
- [x] Manajemen pengguna
- [x] Profil & ganti kata sandi
- [x] Riwayat aktivitas
- [x] Ekspor CSV
- [x] Responsif & tanpa error 500
- [x] 30 pengujian otomatis lulus

---

Dibangun dengan ❤️ menggunakan Laravel dan Tailwind CSS untuk sekretariat yang lebih cepat, rapi, dan transparan.
