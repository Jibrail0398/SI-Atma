# SI-Atma — Sistem Informasi Atma Stir

**SI-Atma** adalah aplikasi web internal untuk mengelola operasional dan administrasi lembaga kursus mengemudi mobil **Atma Stir** yang beroperasi di tiga cabang (**Wirasaba**, **Margasari**, dan **Galuh Mas**).

Sistem ini dirancang untuk memastikan integritas data antara transaksi pembayaran paket, kuota pertemuan siswa, penjadwalan sesi latihan lintas cabang tanpa bentrok (*anti double-booking*), rekapitulasi keuangan (termasuk biaya tambahan sesi malam), serta pencatatan jejak audit (*activity logs*). Selain antarmuka internal, aplikasi ini juga menyediakan endpoint API publik *read-only* untuk menyuplai katalog paket kursus ke *landing page* eksternal.

---

## Daftar Isi

- [Tech Stack](#tech-stack)
- [Peran Pengguna & Fitur Utama](#peran-pengguna--fitur-utama)
- [Aturan Bisnis & Arsitektur Sistem](#aturan-bisnis--arsitektur-sistem)
- [Prasyarat Sistem](#prasyarat-sistem)
- [Panduan Instalasi](#panduan-instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Akun Bawaan (Seeder)](#akun-bawaan-seeder)
- [Dokumentasi API Publik](#dokumentasi-api-publik)
- [Struktur Direktori](#struktur-direktori)
- [Pengujian & Kualitas Kode](#pengujian--kualitas-kode)

---

## Tech Stack

- **Backend:** PHP `^8.3` (dikembangkan pada PHP `8.5`), [Laravel 13](https://laravel.com) (`^13.17`)
- **Frontend:** Blade Templates, [Tailwind CSS v4](https://tailwindcss.com) (`@tailwindcss/vite`), [Flowbite v5](https://flowbite.com), [Alpine.js v3](https://alpinejs.dev), Vite v8
- **Database:** MySQL (`si_atma`) untuk operasional; SQLite (`:memory:`) untuk *automated testing*
- **Ekspor Laporan:** [OpenSpout v5](https://github.com/openspout/openspout) (`openspout/openspout`) untuk pembuatan laporan `.xlsx`
- **Testing & Tooling:** [Pest v5](https://pestphp.com), Laravel Pint, Laravel Pail, Laravel Boost

---

## Peran Pengguna & Fitur Utama

Autentikasi menggunakan `username` dan `password` (tanpa registrasi publik maupun portal login siswa). Hak akses dibagi ke dalam tiga peran:

### 1. Admin (`/admin/*`)
- **Dashboard Analitik & Ekspor Excel (`.xlsx`):** Menampilkan metrik operasional dan keuangan (jumlah siswa, pendapatan paket, biaya tambahan jam malam, ringkasan jadwal) dengan filter cabang dan periode (`harian`, `mingguan`, `bulanan`, `tahunan`), dilengkapi fitur unduh laporan `.xlsx`.
- **Manajemen Admin (`/admin/admins`):** CRUD akun ber-role `admin` secara terpisah lengkap dengan foto profil dan penempatan cabang.
- **Manajemen Instruktur (`/admin/instructors`):** CRUD akun ber-role `instructor`, termasuk pengaturan multi-cabang **Kesediaan Mengajar** (`available_branches`) dan foto profil.
- **Manajemen Siswa (`/admin/students`):** Read, Update, dan Delete data siswa beserta pemantauan sisa kuota pertemuan (`remaining_quota`) dan status (`Aktif`, `Selesai`, `Kedaluwarsa`).
- **Manajemen Pembayaran (`/admin/payments`):**
  - Mendukung pencatatan pembayaran **Siswa Baru** (otomatis membuat profil siswa baru dan mengisi kuota awal) maupun **Siswa Lama** (otomatis memperbarui paket aktif, status, dan menambah kuota pertemuan).
  - Mendukung metode `Transfer` (dengan unggah bukti pembayaran) dan `Tunai` (`Cash`), menggunakan `UUID` sebagai *primary key*.
- **Manajemen Jadwal Kalender (`/admin/schedules`):**
  - Tampilan kalender harian/cabang berbasis 12 slot waktu tetap berdurasi 1 jam (`07:00-08:00` s.d. `19:00-20:00`, dengan jam istirahat `12:00-13:00`).
  - Indikator ketersediaan kapasitas cabang dan status **"Jadwal Habis"** ketika seluruh slot/armada/instruktur penuh.
- **Manajemen Paket Kursus (`/admin/packets`):** CRUD master paket kursus (`Manual` / `Matic`, kuota jam latihan, harga, serta label `Best Seller`).
- **Manajemen Armada Mobil (`/admin/cars`):** CRUD data kendaraan latihan (merek, nomor polisi unik terformat otomatis, jenis transmisi, dan foto).

### 2. Instructor (`/instructor/*`)
- **Kalender Jadwal Mengajar (`/instructor/schedules`):** Melihat jadwal sesi latihan mengemudi dalam tampilan kalender secara *read-only*.

### 3. Superadmin (`/superadmin/*`)
- **Log Aktivitas (`/superadmin/activity-logs`):** Memantau rekam jejak audit sistem yang bersifat *append-only / immutable*, mencakup peristiwa autentikasi (`Login`, `Logout`, `Gagal Login`) serta perubahan data (`Tambah Data`, `Ubah Data`, `Hapus Data`) lengkap dengan perbandingan nilai lama/baru, alamat IP, dan *user agent*.

---

## Aturan Bisnis & Arsitektur Sistem

1. **Anti Double-Booking Global & Validasi Transmisi:**
   - Instruktur, mobil, maupun siswa yang sama tidak dapat dijadwalkan pada tanggal dan slot jam yang sama lintas cabang (kecuali jadwal berstatus `Dibatalkan`).
   - Jenis transmisi mobil (`matic` / `manual`) wajib sesuai dengan jenis transmisi pada paket aktif siswa.
   - Instruktur hanya dapat dijadwalkan pada cabang yang termasuk dalam daftar cabang kesediaan mengajarnya (`available_branches`).
2. **Manajemen Kuota Pertemuan & Pembatalan:**
   - Kuota pertemuan siswa (`remaining_quota`) otomatis berkurang `1` saat status jadwal dikonfirmasi menjadi `Selesai` (`complete`), dan status siswa otomatis berubah menjadi `Selesai` ketika kuota mencapai `0`.
   - Pembatalan jadwal (`cancelled`) **tidak** mengurangi kuota pertemuan siswa.
3. **Biaya Tambahan Sesi Malam:**
   - Jadwal latihan pada slot malam (`17:00-18:00`, `18:00-19:00`, `19:00-20:00`) otomatis dikenakan biaya tambahan (`night_fee`) sebesar **Rp 5.000**.
4. **Integritas Historis & Soft Deletes:**
   - Seluruh 6 tabel operasional (`users`, `packets`, `cars`, `students`, `payments`, `schedules`) menerapkan *Soft Delete* (`deleted_at`) dan *foreign key* `restrictOnDelete()`. Relasi historis menggunakan `withTrashed()` agar riwayat transaksi dan jadwal lama tetap utuh meskipun data master telah dihapus.
   - Tabel `activity_logs` tidak memiliki `updated_at` maupun `deleted_at` untuk menjaga keaslian jejak audit.
5. **UI/UX Terpusat:**
   - Seluruh operasi *Create*, *Update*, dan *Delete* berjalan melalui **Modal** Blade + Alpine.js dengan **Alert Konfirmasi** sebelum hapus, **Toast Notification** untuk umpan balik aksi, kolom pencarian, dan *pagination* dengan input lompat halaman langsung.

---

## Prasyarat Sistem

Pastikan lingkungan pengembangan Anda telah terpasang:

- **PHP** >= `8.3` (direkomendasikan PHP `8.5`) beserta ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `xml`, `ctype`, `json`, `bcmath`, `zip`, `gd`/`fileinfo`)
- **Composer** >= `2.x`
- **Node.js** >= `20.x` & **NPM**
- **MySQL** >= `8.0` (atau MariaDB yang kompatibel)

---

## Panduan Instalasi

1. **Clone repositori dan masuk ke direktori proyek:**

   ```bash
   git clone <url-repositori> si-atma
   cd si-atma
   ```

2. **Instal dependensi PHP dan JavaScript:**

   ```bash
   composer install
   npm install
   ```

3. **Salin file konfigurasi `.env` dan buat *application key*:**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi koneksi database di `.env`:**

   Buat database MySQL bernama `si_atma` (atau sesuaikan dengan konfigurasi Anda), lalu perbarui variabel berikut pada file `.env`:

   ```dotenv
   APP_NAME="SI-Atma"
   APP_URL=http://localhost:8000
   APP_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=si_atma
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   *(Opsional)* Anda dapat mengatur password default untuk akun hasil seeder melalui variabel `APP_PASSWORD` di `.env` (default: `password`).

5. **Jalankan migrasi database beserta data awal (*seeder*) dan tautkan *storage*:**

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

6. **Build aset frontend (untuk produksi atau penggunaan tanpa Vite dev server):**

   ```bash
   npm run build
   ```

---

## Menjalankan Aplikasi

Untuk pengembangan lokal, Anda dapat menjalankan server Laravel, antrean, log, dan Vite secara bersamaan menggunakan skrip bawaan Composer:

```bash
composer run dev
```

Atau jalankan secara terpisah di dua terminal:

```bash
# Terminal 1 — Server PHP Laravel
php artisan serve

# Terminal 2 — Vite HMR (Tailwind CSS v4 & Alpine.js)
npm run dev
```

Akses aplikasi melalui peramban di `http://localhost:8000`.

---

## Akun Bawaan (Seeder)

Menjalankan `php artisan db:seed` (atau `php artisan migrate:fresh --seed`) akan mengisi database dengan:
- **8 akun pengguna** (1 Superadmin, 1 Admin, dan 6 Instruktur lintas cabang)
- **6 paket kursus** (3 Manual & 3 Matic untuk kuota 5, 10, dan 12 jam)
- **6 armada mobil latihan** (3 Manual & 3 Matic)
- **10 data siswa**, **100 riwayat pembayaran**, dan **100 jadwal latihan** yang mematuhi seluruh aturan bisnis.

Gunakan kredensial berikut untuk masuk ke sistem (password default: `password` atau sesuai nilai `APP_PASSWORD`):

| Peran | Username | Password | Penempatan / Kesediaan Cabang |
| :--- | :--- | :--- | :--- |
| **Superadmin** | `superadmin` | `password` | Semua Cabang |
| **Admin** | `admin` | `password` | Semua Cabang |
| **Instructor (Inti)** | `instructor` | `password` | Semua Cabang (`Wirasaba`, `Margasari`, `GaluhMas`) |
| **Instructor** | `instruktur_hendra` | `password` | `Wirasaba`, `Margasari` |
| **Instructor** | `instruktur_dedi` | `password` | `Wirasaba` |
| **Instructor** | `instruktur_agus` | `password` | `Margasari`, `GaluhMas` |
| **Instructor** | `instruktur_rizky` | `password` | `Margasari` |
| **Instructor** | `instruktur_taufik` | `password` | `Wirasaba`, `GaluhMas` |

---

## Dokumentasi API Publik

Sistem menyediakan satu endpoint publik *read-only* untuk kebutuhan katalog paket pada halaman *landing page* Atma Stir, dilindungi oleh *rate limiter* `60 request / menit` per IP.

### Ambil Daftar Paket Kursus

```http
GET /api/packets
```

**Query Parameter (Opsional):**

| Parameter | Tipe | Nilai Valid | Deskripsi |
| :--- | :--- | :--- | :--- |
| `car_type` | `string` | `matic`, `manual` | Memfilter daftar paket berdasarkan jenis transmisi mobil. |

**Contoh Permintaan:**

```bash
curl -X GET "http://localhost:8000/api/packets?car_type=matic" \
     -H "Accept: application/json"
```

**Contoh Respons (`200 OK`):**

```json
{
  "data": [
    {
      "id": 4,
      "name": "Paket Dasar 5 Jam Matic",
      "training_quota": 5,
      "price": 550000,
      "car_type": "matic",
      "best_seller": false
    },
    {
      "id": 5,
      "name": "Paket Reguler 10 Jam Matic",
      "training_quota": 10,
      "price": 850000,
      "car_type": "matic",
      "best_seller": true
    }
  ]
}
```

---

## Struktur Direktori

```text
├── app/
│   ├── Actions/               # Business logic transaksional (Dashboard, Payments, Schedules)
│   ├── Concerns/              # Eloquent Trait (LogsActivity untuk pencatatan audit otomatis)
│   ├── Enums/                 # PHP String-Backed Enums dengan label Bahasa Indonesia
│   ├── Exceptions/            # Custom domain exception (DomainActionException)
│   ├── Http/
│   │   ├── Controllers/       # Controller per domain/role (Admin, Instructor, Superadmin, Api, Auth)
│   │   ├── Middleware/        # Proteksi role & akun aktif (EnsureUserHasRole)
│   │   └── Resources/         # Eloquent API Resource (PacketResource)
│   ├── Listeners/             # Listener audit event autentikasi (LogAuthenticationActivity)
│   └── Models/                # Eloquent Models (User, Packet, Car, Student, Payment, Schedule, ActivityLog)
├── database/
│   ├── factories/             # Model Factories beserta state domain
│   ├── migrations/            # Skema tabel, indeks komposit, & soft deletes
│   └── seeders/               # UserSeeder, CatalogSeeder, OperationalDataSeeder
├── docs/                      # Dokumentasi desain arsitektur & spesifikasi kebutuhan
├── resources/
│   └── views/
│       ├── admin/             # Halaman dashboard & modul CRUD Admin
│       ├── auth/              # Halaman login
│       ├── components/        # Komponen Blade terpusat (modal, toast, kalender, tabel/pagination)
│       ├── instructor/        # Halaman kalender jadwal Instructor
│       └── superadmin/        # Halaman pemantauan log aktivitas Superadmin
├── routes/
│   ├── api.php                # Endpoint publik GET /api/packets
│   └── web.php                # Rute web terproteksi per role
└── tests/
    ├── Feature/               # Pengujian skema DB, seeder, auth, CRUD, jadwal, dashboard, & API
    └── Unit/                  # Pengujian unit domain Enums
```

---

## Pengujian & Kualitas Kode

Proyek ini menggunakan **Pest v5** dengan database SQLite *in-memory* untuk pengujian otomatis serta **Laravel Pint** untuk menjaga konsistensi gaya penulisan kode PHP.

```bash
# Menjalankan seluruh rangkaian Unit & Feature Test
php artisan test --compact

# Atau melalui skrip Composer
composer test

# Menjalankan file atau filter test tertentu
php artisan test --compact --filter=SchedulesAndDashboardTest

# Memeriksa dan merapikan format kode PHP dengan Laravel Pint
vendor/bin/pint
```
