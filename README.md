<div align="center">

<img src="public/images/simpul-logo.png" alt="Logo SIMPUL" width="96" />

# SIMPUL

### Sistem Informasi Manajemen Praktik Universitas Lampung

*Platform terintegrasi untuk mengelola seluruh siklus Kuliah Praktik (KP) mahasiswa secara **end-to-end** — mulai dari eksplorasi mitra, pengajuan berkas, penerbitan surat rekomendasi, logbook harian, bimbingan dosen, penjadwalan sidang anti-bentrok, hingga direktori ulasan alumni.*

<p>
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" />
  <img src="https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 8" />
  <img src="https://img.shields.io/badge/PHPUnit-12.x-3C9CD7?style=for-the-badge&logo=php&logoColor=white" alt="PHPUnit 12" />
  <img src="https://img.shields.io/badge/Vercel-Ready-000000?style=for-the-badge&logo=vercel&logoColor=white" alt="Vercel Ready" />
  <img src="https://img.shields.io/badge/License-MIT-10B981?style=for-the-badge" alt="License MIT" />
</p>

[Tentang Proyek](#-tentang-proyek) •
[Fitur Utama](#-fitur-utama-berdasarkan-role) •
[Arsitektur & Alur](#-arsitektur--alur-kerja-sistem) •
[Struktur Direktori](#-struktur-direktori) •
[Instalasi](#-instalasi--konfigurasi-lokal) •
[Akun Demo](#-akun-demo-seeder) •
[Pengujian](#-pengujian--kualitas-kode) •
[Deployment](#-deployment)

</div>

---

## 📌 Tentang Proyek

**SIMPUL** (*Sistem Informasi Manajemen Praktik Universitas Lampung*) adalah aplikasi web berbasis **Laravel 13** yang dirancang untuk mendigitalisasi dan mengotomatisasi pengelolaan Kuliah Praktik (KP) pada lingkungan akademik jurusan/program studi.

Selama ini, proses administrasi KP sering tersebar antara formulir manual, surat-menyurat fisik, pencatatan logbook terpisah, serta penjadwalan seminar yang rawan bentrok ruangan. SIMPUL menyatukan seluruh alur tersebut ke dalam **tiga portal terisolasi berbasis peran (RBAC)** dengan validasi aturan bisnis terpusat:

| Aktor | Portal Prefix | Fokus Utama |
| :--- | :--- | :--- |
| **Mahasiswa** | `/mahasiswa/*` | Eksplorasi mitra & kuota real-time, pengajuan KP individu/kelompok, unduh surat rekomendasi, logbook harian, laporan akhir, pendaftaran sidang, dan ulasan alumni. |
| **Dosen Pembimbing** | `/dosen/*` | Pemantauan progres mahasiswa bimbingan melalui *4-stage stepper gating*, review logbook & laporan akhir, serta input nilai sidang KP. |
| **Admin Jurusan** | `/admin/*` | Analitik dashboard, manajemen akun mahasiswa & dosen, pengelolaan mitra, verifikasi berkas & penerbitan surat rekomendasi, plotting pembimbing, penjadwalan sidang anti-bentrok, serta moderasi ulasan alumni. |

---

## ✨ Fitur Utama Berdasarkan Role

### 1. Portal Mahasiswa (`/mahasiswa/*`)
- **Registrasi Mandiri & Profil Akademik**: Registrasi khusus mahasiswa (NPM, fakultas, program studi, nomor HP) dalam transaksi database atomik, lengkap dengan manajemen profil, ubah kata sandi, dan editor foto profil (`avatar`).
- **Katalog Perusahaan & Kuota Real-Time**: Pencarian instansi mitra (*case-insensitive*) dengan indikator kapasitas per **Tahun Pelajaran & Periode KP** (aturan terpusat: **1 kelompok** atau maksimal **3 individu** per periode aktif).
- **Pengajuan KP Individu & Kelompok**:
  - Unggah berkas persyaratan (KRS & Transkrip Nilai dalam format PDF/JPG/PNG maks. 5 MB).
  - Pembuatan grup KP otomatis beserta penambahan anggota berdasarkan NPM.
  - Penomoran kode pengajuan otomatis berformat `KP-0001` (seragam untuk seluruh anggota dalam satu kelompok).
  - Edit pengajuan selama berstatus `pending`, pembatalan pengajuan, serta unduh/cetak **Surat Rekomendasi KP** dan konfirmasi penerimaan/penolakan dari instansi.
- **Logbook Kegiatan Harian**: Pencatatan aktivitas harian dengan validasi jam mulai–selesai, output, kendala, solusi, serta bukti dokumentasi (file gambar/PDF atau URL HTTP/HTTPS). Penyimpanan logbook pertama otomatis mengaktifkan status KP dari `approved` menjadi `in_progress`.
- **Laporan Akhir & Pendaftaran Sidang KP**: Unggah naskah laporan akhir (tersinkronisasi untuk seluruh anggota kelompok), ajukan tanggal & ruang seminar pilihan, serta pantau jadwal dan nilai akhir.
- **Direktori Ulasan Pengalaman Alumni**: Jelajahi pengalaman mahasiswa terdahulu (posisi magang, proses seleksi, *tech stack/skills*, dan ulasan instansi) serta tulis ulasan setelah status KP dinyatakan `completed`.

### 2. Portal Dosen Pembimbing (`/dosen/*`)
- **Auto-Provisioning Profil Pembimbing**: Trait `ResolvesSupervisor` memastikan profil dosen pembimbing tersedia otomatis saat mengakses portal dosen.
- **Stepper Gating 4 Tahap (`BimbinganController`)**: Navigasi bimbingan terstruktur yang menjaga integritas urutan akademik:
  1. **Informasi KP** → detail instansi, periode, kelompok, dan status.
  2. **Logbook** → review catatan harian dengan status `approved` atau `revision` beserta catatan pembimbing.
  3. **Laporan Akhir** → terbuka setelah syarat logbook terpenuhi; dosen dapat mengunduh naskah laporan dan memberikan status persetujuan/revisi.
  4. **Sidang & Nilai** → input nilai huruf (`A`–`E`) atau angka (`0–100`) serta catatan evaluasi.
- **Otomatisasi Status Lulus**: Pengisian nilai sidang oleh dosen secara otomatis menandai `sidang_kps` dan `internships` sebagai `completed`, mengubah status mahasiswa (termasuk seluruh anggota kelompok) menjadi `alumni`, serta mengirim notifikasi ke mahasiswa.

### 3. Portal Admin Jurusan (`/admin/*`)
- **Dashboard Analitik & Monitoring Terpadu**: Ringkasan KPI, grafik **Tren Logbook Bulanan** (`LogbookTrend`), grafik **Sebaran Perusahaan**, serta filter Monitoring KP berdasarkan **Tahun Pelajaran**, **Periode KP** (*Periode 1: Des–Feb*, *Periode 2: Jun–Agu*), dan **Klasifikasi Fase** (`applying`, `in_progress`, `completed`).
- **Manajemen Pengguna & Keamanan Sesi**: CRUD akun Mahasiswa dan Dosen Pembimbing (`PeopleController`) dengan fitur nonaktif akun (`is_active = false`) yang langsung menghentikan sesi login aktif di database.
- **Verifikasi Berkas & Penerbitan Surat Rekomendasi**: Pemeriksaan berkas KRS/Transkrip, validasi kuota mitra per periode, penerbitan nomor & dokumen Surat Rekomendasi KP (`letter_issued`), atau penolakan dengan catatan revisi (`rejected`).
- **Plotting Dosen Pembimbing**: Penetapan dosen pembimbing yang otomatis disinkronkan ke seluruh anggota pada `group_id` yang sama dan memicu notifikasi ke dosen serta mahasiswa.
- **Penjadwalan Ruang Sidang Anti-Bentrok (`SidangSchedule`)**: Validasi otomatis bentrok ruangan pada 4 ruang seminar resmi (**Ruang Seminar A–D**) dalam rentang waktu **±59 menit**, lengkap dengan opsi persetujuan jadwal (`scheduled`) maupun penolakan pengajuan sidang (`rejected`) dengan alasan wajib.
- **Moderasi Ulasan Alumni**: Kurasi (*Publish / Unpublish*) ulasan pengalaman alumni sebelum tampil di katalog publik mahasiswa.

### 4. Keamanan & Fitur Lintas Sistem
- **Role-Based Access Control (RBAC)**: `RoleMiddleware` memisahkan akses `/mahasiswa/*`, `/dosen/*`, dan `/admin/*`, serta rute `/dashboard` yang mengarahkan pengguna secara otomatis sesuai perannya.
- **Session Timeout & Heartbeat**: Modal peringatan akhir sesi (`partials/session-timeout.blade.php` + `public/js/session-timeout.js`) yang terhubung dengan `POST /session/heartbeat`.
- **Notifikasi Real-Time Polling**: Pusat notifikasi per role (tandai dibaca, tandai semua, hapus) didukung *polling* endpoint `GET /notifications/unread-count`.
- **Abstraksi Storage Portabel (`UploadStorage`)**: Mendukung disk `public` lokal maupun object storage S3/Supabase S3 (`UPLOAD_DISK=s3`) beserta rute fallback `/storage/{path}` dengan header `X-Content-Type-Options: nosniff`.

---

## 🏗 Arsitektur & Alur Kerja Sistem

SIMPUL dibangun dengan pola **Monolithic MVC** yang diperkuat oleh layer **Domain Support** (`app/Support/`) untuk menjaga konsistensi aturan bisnis di seluruh portal:

- `KpPeriod` — Penentuan Tahun Pelajaran dan pemetaan **Periode 1 (Des–Feb)** & **Periode 2 (Jun–Agu)**.
- `KpClassification` — Pengelompokan status KP ke fase `applying`, `in_progress`, `completed`, dan `rejected`.
- `ApplicationCode` — Generator kode pengajuan unik berformat `KP-XXXX`.
- `SidangSchedule` — Manajemen 4 ruang seminar resmi dan deteksi bentrok jadwal `±59 menit`.
- `LogbookTrend` — Agregasi tren aktivitas logbook bulanan (6 bulan terakhir).
- `UploadStorage` — Abstraksi penyimpanan berkas lintas disk lokal (`public`) dan cloud (`s3`).

### Alur End-to-End Lintas Role

```mermaid
flowchart LR
    subgraph M["Mahasiswa"]
        M1["1. Eksplorasi Mitra & Ajukan KP"]
        M2["3. Unduh Surat & Konfirmasi Instansi"]
        M3["5. Isi Logbook Harian"]
        M4["7. Unggah Laporan & Ajukan Sidang"]
        M5["10. Tulis Ulasan Alumni"]
    end

    subgraph A["Admin Jurusan"]
        A1["2. Verifikasi Berkas & Terbitkan Surat"]
        A2["4. Tetapkan Dosen Pembimbing"]
        A3["8. ACC Jadwal Sidang (Cek Bentrok ±59m)"]
        A4["11. Moderasi & Publish Ulasan"]
    end

    subgraph D["Dosen Pembimbing"]
        D1["6. Review Logbook & Laporan Akhir"]
        D2["9. Nilai Sidang KP (Status Completed)"]
    end

    M1 --> A1 --> M2 --> A2 --> M3 --> D1 --> M4 --> A3 --> D2 --> M5 --> A4
```

### State Machine Status Pengajuan & KP (`internships.status`)

```mermaid
stateDiagram-v2
    [*] --> pending: Mahasiswa mengirim pengajuan KP
    pending --> letter_issued: Admin ACC berkas & terbitkan surat
    pending --> rejected: Admin tolak berkas
    letter_issued --> approved: Mahasiswa konfirmasi diterima instansi
    letter_issued --> rejected: Ditolak instansi / dibatalkan / kuota penuh
    approved --> in_progress: Logbook pertama disimpan / diubah Admin
    in_progress --> completed: Dosen input nilai sidang KP
    completed --> [*]
```

### Skema Relasi Basis Data (ERD)

```mermaid
erDiagram
    users ||--o| students : "has one"
    users ||--o| supervisors : "has one"
    users ||--o{ notifications : "receives"

    students ||--o{ internships : "applies"
    supervisors ||--o{ internships : "supervises"
    companies ||--o{ internships : "hosts"
    internship_groups ||--o{ internships : "groups"
    internship_groups ||--o{ internship_group_members : "contains"
    students ||--o{ internship_group_members : "joins"

    internships ||--o{ internship_logs : "records"
    internships ||--o{ internship_reports : "submits"
    internships ||--o| sidang_kps : "schedules"
    internships ||--o{ internship_experiences : "produces"
    companies ||--o{ internship_experiences : "reviewed in"
```

---

## 🛠 Tech Stack

| Kategori | Teknologi & Versi |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel Framework `^13.17`, Laravel Tinker `^3.0` |
| **Frontend** | Blade Templates, Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), Vite `^8.0.0`, Vanilla JS |
| **Database** | SQLite (default lokal), mendukung MySQL & PostgreSQL |
| **Storage** | Laravel Filesystem (`public` lokal / S3-compatible seperti Supabase Storage) |
| **Testing & QA** | PHPUnit `^12.5.12`, Mockery `^1.6`, FakerPHP `^1.23`, Laravel Pint `^1.27` |
| **Dev & Monitoring** | Laravel Pail `^1.2.5`, Laravel Boost `^2.10`, Concurrently `^10.0.3` |
| **Deployment** | Vercel Serverless (`vercel-php@0.7.4` via `vercel.json` & `api/index.php`) |

---

## 📁 Struktur Direktori

```text
simpul_pwl/
├── api/
│   └── index.php                     # Entrypoint serverless untuk deployment Vercel
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php    # Autentikasi, registrasi mahasiswa, & reset password
│   │   │   ├── Concerns/             # Trait reusable (ManagesUserAvatar, ManagesUserPassword)
│   │   │   ├── Admin/                # Dashboard, People, Workflow, Notification, Profile
│   │   │   ├── Dosen/                # Dashboard, Bimbingan, Logbook, Report, Sidang, Profile
│   │   │   └── Student/              # Dashboard, Company, Application, Logbook, Report, Sidang, Experience
│   │   └── Middleware/
│   │       └── RoleMiddleware.php    # Proteksi rute berbasis role (student/supervisor/admin)
│   ├── Models/                       # 12 Eloquent Models (User, Student, Supervisor, Company, Internship, dll.)
│   └── Support/                      # Domain helpers (ApplicationCode, KpClassification, KpPeriod, LogbookTrend, SidangSchedule, UploadStorage)
├── bootstrap/
│   └── app.php                       # Konfigurasi routing, middleware alias, & adaptasi /tmp Vercel
├── database/
│   ├── migrations/                   # 30 migrasi skema inti & peningkatan fitur
│   └── seeders/
│       └── DatabaseSeeder.php        # Seeder lengkap Admin, Dosen, Mahasiswa, Mitra, Kelompok, Logbook, Laporan & Sidang
├── public/
│   ├── css/simpul-admin.css          # Stylesheet khusus portal admin
│   ├── images/                       # Aset visual (simpul-logo.png, hero-students.png)
│   └── js/                           # Script interaktif (session-timeout.js, unread-notifications.js)
├── resources/
│   └── views/
│       ├── auth/                     # Halaman login, register, forgot & reset password
│       ├── layouts/                  # 3 layout portal terpisah (student, dosen, admin)
│       ├── partials/                 # Komponen UI bersama (grafik, modal feedback, rubrik sidang, avatar editor)
│       ├── admin/                    # View portal Admin Jurusan
│       ├── dosen/                    # View portal Dosen Pembimbing
│       ├── student/                  # View portal Mahasiswa
│       └── welcome.blade.php         # Landing page publik SIMPUL
├── routes/
│   └── web.php                       # Definisi rute publik, auth, dan 3 portal terisolasi
├── tests/
│   ├── Feature/                      # 9 file Feature Test mencakup seluruh alur lintas role
│   └── Unit/                         # Unit tests
├── .env.example                      # Template environment lokal & konfigurasi S3/Supabase
├── composer.json                     # Dependensi PHP & skrip setup/dev/test
├── package.json                      # Dependensi Vite & Tailwind CSS v4
└── vercel.json                       # Konfigurasi routing & environment produksi Vercel
```

---

## 🚀 Instalasi & Konfigurasi Lokal

### Prasyarat
- **PHP** `>= 8.3` (ekstensi `pdo_sqlite` / `pdo_pgsql` / `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`)
- **Composer** `>= 2.x`
- **Node.js** `>= 18.x` & **npm**

### Langkah Cepat (Direkomendasikan)

1. **Clone repository**
   ```bash
   git clone https://github.com/TiwiMustikaDewi/simpul_pwl.git
   cd simpul_pwl
   ```

2. **Jalankan skrip setup otomatis dari `composer.json`**
   ```bash
   composer run setup
   ```
   > Perintah ini akan menjalankan `composer install`, menyalin `.env.example` menjadi `.env`, menghasilkan `APP_KEY`, menjalankan migrasi database, menginstal paket `npm`, dan membuild aset Vite.

3. **Isi data demo (*seeding*) dan tautkan penyimpanan publik**
   ```bash
   php artisan db:seed
   php artisan storage:link
   ```

4. **Jalankan server pengembangan**
   ```bash
   composer run dev
   ```
   Atau jalankan secara terpisah:
   ```bash
   php artisan serve
   npm run dev
   ```
   Akses aplikasi melalui browser di `http://localhost:8000`.

### Catatan Konfigurasi `.env` Penting
- **Database Default**: `.env.example` menggunakan `DB_CONNECTION=sqlite`. Pastikan file `database/database.sqlite` tersedia jika menggunakan SQLite (atau sesuaikan kredensial MySQL/PostgreSQL).
- **Session Timeout**: Diatur melalui `SESSION_LIFETIME=5` (dalam menit) yang terhubung dengan dialog *auto-timeout* di frontend.
- **Penyimpanan Upload**: `UPLOAD_DISK=public` untuk penyimpanan lokal, atau `UPLOAD_DISK=s3` untuk integrasi object storage (misalnya Supabase S3 Storage).

---

## 🔑 Akun Demo (Seeder)

Setelah menjalankan `php artisan db:seed`, akun berikut siap digunakan untuk menguji seluruh skenario lintas peran.

> **Password untuk seluruh akun seeder:** `password123`

| Role | Nama | Email | Skenario Demo yang Tersedia |
| :--- | :--- | :--- | :--- |
| **Admin Jurusan** | Dinar Aisa Artika | `admin@simpul.test` | Dashboard KPI, tren logbook, verifikasi berkas & surat rekomendasi, plotting dosen, penjadwalan sidang, dan moderasi ulasan. |
| **Dosen Pembimbing** | Dr. Ing. Ahmad Zarkasi, S.Kom., M.T. | `dosen@simpul.test` | Stepper bimbingan Tiwi/Yulia/Zahra, review logbook & laporan akhir, serta input nilai sidang Zahra (`scheduled`). |
| **Mahasiswa (KP Kelompok)** | Tiwi Mustika Dewi | `tiwi@simpul.test` | KP Kelompok di Diskominfo Lampung, logbook dengan berbagai status (`submitted`, `approved`, `revision`), laporan, & pengajuan sidang. |
| **Mahasiswa (KP Individu)** | Zahra Ayesha Nurdina | `zahra@simpul.test` | KP Individu di PT Telkom Indonesia dengan jadwal sidang `scheduled` di Ruang Seminar A. |
| **Mahasiswa (Belum KP)** | Dinar Aisa Artika | `dinar@simpul.test` | Menguji eksplorasi perusahaan, cek kuota instansi, dan alur pengajuan kesiapan KP baru. |
| **Mahasiswa (Alumni)** | Rian Pratama | `alumni@simpul.test` | KP berstatus `completed` beserta ulasan alumni tervalidasi pada PT Telkom Indonesia. |

---

## 🧪 Pengujian & Kualitas Kode

Proyek ini dilengkapi dengan rangkaian **Feature Test** menggunakan PHPUnit 12 (berbasis SQLite `:memory:` di `phpunit.xml`) serta *formatter* Laravel Pint.

### Cakupan Feature Tests (`tests/Feature/`)
- `AuthRegistrationTest.php` — Autentikasi, pembatasan registrasi mandiri mahasiswa, dan alur reset kata sandi.
- `StudentPortalTest.php` — Katalog perusahaan & kuota, pengajuan KP individu/kelompok, surat rekomendasi, logbook, laporan, sidang, dan ulasan.
- `DosenWorkflowTest.php` — Otorisasi bimbingan, *4-stage stepper gating*, review logbook/laporan, dan penilaian sidang.
- `AdminWorkflowTest.php` — Verifikasi pengajuan, plotting dosen, monitoring KP, penjadwalan sidang anti-bentrok, dan moderasi ulasan.
- `AdminPeopleManagementTest.php` — Manajemen akun mahasiswa/dosen serta terminasi sesi saat akun dinonaktifkan.
- `ProfilePasswordTest.php` — Pembaruan profil, unggah/hapus avatar, dan penggantian kata sandi lintas role.
- `NotificationCountTest.php` — Endpoint *unread count* dan pengelolaan notifikasi.
- `SessionTimeoutTest.php` — Mekanisme *session heartbeat* dan validasi batas waktu sesi.

### Menjalankan Pengujian & Code Formatting

```bash
# Menjalankan seluruh test suite
composer run test
# atau
php artisan test --compact

# Memeriksa & merapikan standar kode PHP menggunakan Laravel Pint
./vendor/bin/pint
```

---

## ☁️ Deployment

Repository ini sudah dikonfigurasi untuk deployment *serverless* di **Vercel** dengan dukungan penyimpanan objek eksternal (seperti **Supabase S3 Storage**):

1. **`vercel.json` & `api/index.php`**: Mengarahkan seluruh rute dinamis melalui runtime `vercel-php@0.7.4`, sementara aset hasil build Vite disajikan dari `public/build/`.
2. **Read-Only Filesystem Handling**: `bootstrap/app.php` otomatis mengalihkan `storage_path` ke `/tmp/storage` saat variabel lingkungan `VERCEL` terdeteksi.
3. **Persistent File Uploads**: Untuk lingkungan produksi serverless, pasang `league/flysystem-aws-s3-v3` dan atur variabel `UPLOAD_DISK=s3` beserta kredensial `AWS_*` di `.env` / dashboard environment Vercel (lihat contoh konfigurasi di `.env.example`).

---

## 📄 Lisensi

Proyek ini menggunakan lisensi [MIT License](https://opensource.org/licenses/MIT).

---

<div align="center">
  <sub>Dikembangkan untuk pengelolaan Kuliah Praktik yang lebih terstruktur, transparan, dan terintegrasi — <strong>SIMPUL Universitas Lampung</strong></sub>
</div>
