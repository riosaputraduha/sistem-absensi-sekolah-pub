<div align="center">

# Sistem Informasi Absensi & Administrasi Sekolah

Platform web terpadu untuk mengelola kehadiran guru dan siswa, perizinan, rekap kehadiran, laporan PDF, serta evaluasi kinerja guru dalam satu aplikasi.

![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-5-646CFF?style=flat-square&logo=vite&logoColor=white)
![PHPUnit](https://img.shields.io/badge/Tests-PHPUnit-3FB950?style=flat-square&logo=php&logoColor=white)

</div>

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Fitur Utama](#fitur-utama)
- [Peran Pengguna](#peran-pengguna)
- [Teknologi](#teknologi)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi](#instalasi)
- [Akun Demo](#akun-demo)
- [Struktur Proyek](#struktur-proyek)
- [Pengujian](#pengujian)
- [Dokumentasi](#dokumentasi)
- [Lisensi](#lisensi)

## Tentang Proyek

Sistem Informasi Absensi & Administrasi Sekolah adalah aplikasi Laravel untuk digitalisasi operasional harian sekolah: guru melakukan check-in mandiri, mencatat absensi siswa per jadwal mengajar, mengajukan izin beserta dokumen pendukung, sementara admin dan kepala sekolah memantau kehadiran, menyetujui izin, dan mengunduh laporan.

Aplikasi menerapkan aturan bisnis yang saling terhubung — check-in guru menjadi prasyarat pengisian absensi siswa, hari libur pada kalender akademik memblokir check-in, dan periode rekap otomatis mengecualikan hari non-aktif — sehingga data yang dihasilkan konsisten dengan kalender sekolah.

## Fitur Utama

### Absensi & Kehadiran

| Fitur | Keterangan |
|-------|------------|
| Check-in guru harian | Check-in mandiri dalam rentang jam masuk sekolah; status `hadir`/`terlambat` dihitung otomatis dari pengaturan jam masuk |
| Kalender akademik | Check-in diblokir pada hari Minggu dan tanggal bertipe `libur`; tanggal ujian dan kegiatan tetap aktif |
| Absensi siswa per jadwal | Pencatatan kehadiran siswa pada jam mengajar aktif; hanya dapat dilakukan setelah guru check-in |
| Kelola absensi guru (admin) | Input dan koreksi absensi guru dengan tanggal kanonik, unik per guru per tanggal |

### Perizinan

| Fitur | Keterangan |
|-------|------------|
| Pengajuan izin guru | Guru mengajukan izin/sakit dengan unggahan dokumen pendukung |
| Approval terpusat | Admin dan kepala sekolah menyetujui atau menolak; alasan penolakan dan waktu keputusan tersimpan |
| Dokumen terproteksi | Unduhan dokumen hanya untuk pengguna terautentikasi yang berwenang |

### Rekap & Laporan

| Fitur | Keterangan |
|-------|------------|
| Rekap kehadiran | Rekap guru dan siswa per periode, dengan pengecualian hari non-aktif pada rekap siswa |
| Laporan PDF | Empat laporan siap unduh: absensi guru, absensi siswa, perizinan, dan disiplin guru |
| Rekap absensi guru | Ringkasan bulanan beserta tanggal kehadiran kanonik |

### Administrasi & Lainnya

| Fitur | Keterangan |
|-------|------------|
| Master data | Tahun ajaran (dengan rentang tanggal semester), kelas, wali kelas, siswa, dan jadwal |
| Kartu pelajar & QR | Unduh QR code dan kartu pelajar siswa |
| Pengaturan sekolah | Identitas sekolah, logo, serta jam masuk dan jam pulang |
| Pendukung keputusan | Penilaian kinerja guru dengan metode SAW untuk kepala sekolah, mempertimbangkan kehadiran terjadwal, ketepatan waktu, dan kelengkapan absensi siswa |
| Autentikasi | Login dengan captcha, registrasi dinonaktifkan, dan redirect otomatis sesuai peran |

## Peran Pengguna

| Peran | Halaman Awal | Cakupan |
|-------|--------------|---------|
| Admin | `/admin` | Master data, absensi guru, persetujuan izin, laporan PDF, pengaturan sekolah |
| Guru | `/dashboard` | Check-in harian, absensi siswa, pengajuan izin, rekap kehadiran pribadi |
| Kepala Sekolah | `/principal` | Monitoring kehadiran guru, persetujuan izin, pendukung keputusan SAW |

## Teknologi

| Lapisan | Teknologi |
|---------|-----------|
| Framework | Laravel 13.x, PHP 8.3+ |
| Frontend | Blade, Bootstrap 5, Sass, Vite 5 |
| Database | MySQL / MariaDB |
| Otorisasi | `spatie/laravel-permission` (role & permission) |
| Laporan | `barryvdh/laravel-dompdf` |
| QR Code | `simplesoftwareio/simple-qrcode` |
| Pengujian | PHPUnit 12 |

## Kebutuhan Sistem

- PHP **8.3+** beserta ekstensi standar Laravel (openssl, pdo, mbstring, tokenizer, xml, ctype, json)
- Composer 2
- Node.js 18+ dan npm
- MySQL 8+ atau MariaDB 10.4+
- Web server (Laragon/Apache, Nginx, atau `php artisan serve`)

## Instalasi

```bash
git clone https://github.com/riosaputraduha/sistem-absensi-sekolah-pub.git
cd sistem-absensi-sekolah-pub

composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database dan zona waktu pada `.env`:

```dotenv
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_sekolah
DB_USERNAME=root
DB_PASSWORD=
```

> `APP_TIMEZONE` menentukan perhitungan jendela jam masuk dan status keterlambatan. Gunakan `Asia/Jakarta` agar sesuai dengan kalender sekolah.

Lanjutkan dengan migrasi, data demo, dan build aset frontend:

```bash
php artisan migrate --seed
php artisan storage:link

npm install
npm run build                 # produksi; gunakan `npm run dev` saat pengembangan
php artisan serve
```

Aplikasi dapat diakses di `http://localhost:8000` dan pengguna akan diarahkan ke halaman sesuai perannya setelah login. Seeder bersifat idempotent sehingga aman dijalankan ulang.

## Akun Demo

Data demo (`DemoSchoolSeeder`) menyediakan akun berikut dengan password `password`:

| Peran | Email |
|-------|-------|
| Admin | `admin@sekolah-demo.test` |
| Kepala Sekolah | `kepala@sekolah-demo.test` |
| Guru | `candra@sekolah-demo.test` |

Seluruh akun guru demo menggunakan domain `@sekolah-demo.test` dengan password yang sama. Data demo memakai identitas sekolah fiktif dan tidak merujuk ke institusi nyata. **Ganti kredensial ini sebelum aplikasi dipakai di lingkungan produksi; seeder demo juga menolak berjalan saat `APP_ENV=production`.**

## Struktur Proyek

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/         # Master data, absensi guru, approval, laporan
│   │   ├── Auth/          # Login & autentikasi bawaan laravel/ui
│   │   ├── Guru/          # Check-in, absensi siswa, izin, rekap
│   │   ├── Principal/     # Pendukung keputusan (SAW)
│   │   └── HomeController.php
│   ├── Middleware/        # Pembatasan akses per peran
│   └── Requests/          # Validasi form
├── Models/                # User, Teacher, Siswa, Kelas, Jadwal, Absensi, dll.
└── Support/               # SchoolCalendar, SchoolSchedule

database/
├── migrations/            # Skema database
└── seeders/               # RoleSeeder, DemoSchoolSeeder

resources/views/
├── pages/admin|guru|principal/
├── layouts/
└── pdf/                   # Template laporan dompdf

routes/web.php             # Seluruh route per peran
tests/                     # Feature & unit test PHPUnit
```

## Pengujian

```bash
php artisan test                                   # seluruh suite
php artisan test --filter=TeacherCheckInTest       # tes tertentu
php artisan test tests/Feature/LeaveRequestTest.php
```

Cakupan pengujian mencakup alur absensi guru dan siswa, perizinan dan approval, rekap, ekspor laporan, kalender akademik, serta pendukung keputusan.

## Dokumentasi

README ini mencakup gambaran fitur, peran pengguna, teknologi, instalasi, akun demo, struktur proyek, dan pengujian. Dokumen operasional internal tidak dipublikasikan.

## Lisensi

Kode sumber menggunakan lisensi MIT. Lihat [LICENSE](LICENSE) dan metadata `composer.json`.
