# DESIGN.md — Sistem Desain UI Atma Stir (SI-Atma)

**Mode Permukaan:** `Operate` (Aplikasi Operasional Internal: Dashboard, Tabel CRUD, Kalender Penjadwalan, & Audit Log)  
**Tema Visual:** *Fun & Energetic Yellow* — Hangat, Bertenaga, Kontras Tajam, & Rendah Kelelahan Mata  
**Stack Frontend:** Laravel 13 Blade + Tailwind CSS v4 (`@theme` CSS-first) + Flowbite + Alpine.js v3  
**Bahasa Antarmuka:** 100% Bahasa Indonesia (Natural & Profesional)  
**Dokumen Arsitektur Pendamping:** `docs/DESIGN.md`

---

## 1. Filosofi & Mode Permukaan (`Operate`)

SI-Atma dipakai setiap hari oleh **Admin**, **Instruktur**, dan **Superadmin** untuk mencatat pembayaran, mengatur jadwal mobil/instruktur di 3 cabang (`Wirasaba`, `Margasari`, `GaluhMas`), dan memantau laporan kas. Karena ini aplikasi kerja berdurasi panjang (*high-frequency operational tool*), desain mengikuti prinsip mode **Operate**:

1. **Energi Brand Tanpa Melelahkan Mata:** Warna kuning cerah khas Atma Stir (`#FACC15`) dipakai secara terarah pada *primary CTA*, item navigasi aktif, penanda fokus, dan *highlight* ringan (`#FFFBEB`)—**bukan** membanjiri seluruh latar belakang halaman.
2. **Kanvas Tenang & Bersih:** Latar utama menggunakan *warm off-white* (`#F8FAFC`) dengan kartu putih bersih (`#FFFFFF`) dan garis tepi halus (`#E2E8F0`) agar angka, tabel, dan jadwal mudah dipindai berjam-jam.
3. **Kepadatan Informasi Terukur:** Prioritaskan pemindaian cepat (*scannability*), angka sejajar (`tabular-nums` untuk Rupiah, kuota, dan jam), dan aksi langsung melalui **Modal** tanpa memutus konteks halaman.
4. **Satu Bahasa Desain untuk Semua Peran:** Halaman Admin, Kalender *Read-Only* Instruktur, dan Log Aktivitas Superadmin mewarisi token warna, komponen Blade, tipografi, dan responsivitas yang sama.

---

## 2. Sistem Token Warna (Tailwind CSS v4 `@theme` & Flowbite)

Seluruh warna didefinisikan secara CSS-first melalui blok `@theme` di `resources/css/app.css` (tanpa `tailwind.config.js`) sehingga kelas utilitas Tailwind v4 (`bg-brand-400`, `text-ink`, `border-line`) dan komponen Flowbite tetap seragam.

### 2.1 Token Warna Utama (`@theme`)

```css
@theme {
    /* Brand — Fun & Energetic Yellow */
    --color-brand-50: #FFFBEB;   /* Highlight lembut, baris/nav aktif, badge ringan */
    --color-brand-100: #FEF3C7;  /* Hover highlight lembut, latar ikon kartu KPI */
    --color-brand-200: #FDE68A;  /* Border aksen kuning halus */
    --color-brand-300: #FDE047;  /* Focus ring & aksen sekunder */
    --color-brand-400: #FACC15;  /* PRIMARY ACTION & aksen aktif utama */
    --color-brand-500: #EAB308;  /* Hover state tombol primary */
    --color-brand-600: #CA8A04;  /* Active/pressed border & teks aksen di latar putih */
    --color-brand-700: #A16207;  /* Teks label kuning gelap di atas brand-50 */

    /* Surfaces & Neutrals (Slate) */
    --color-canvas: #F8FAFC;     /* slate-50 — Latar utama halaman */
    --color-surface: #FFFFFF;    /* white — Kartu, modal, tabel, sidebar */
    --color-surface-muted: #F1F5F9; /* slate-100 — Header tabel, blok istirahat, input readonly */
    --color-line: #E2E8F0;       /* slate-200 — Garis tepi kartu, divider, border tabel */
    --color-line-strong: #CBD5E1;/* slate-300 — Border input form */

    /* Typography / Ink */
    --color-ink: #0F172A;        /* slate-900 — Teks utama & WAJIB di atas kuning */
    --color-ink-secondary: #334155; /* slate-700 — Label form & teks isi sekunder */
    --color-ink-muted: #64748B;  /* slate-500 — Placeholder, timestamp created_at, caption */

    /* Semantic Operational States */
    --color-success-bg: #ECFDF5;    /* emerald-50 */
    --color-success-border: #A7F3D0;/* emerald-200 */
    --color-success-text: #065F46;  /* emerald-800 */
    --color-success-solid: #059669; /* emerald-600 */

    --color-warning-bg: #FFFBEB;    /* amber-50 */
    --color-warning-border: #FDE68A;/* amber-200 */
    --color-warning-text: #92400E;  /* amber-800 */
    --color-warning-solid: #D97706; /* amber-600 */

    --color-danger-bg: #FFF1F2;     /* rose-50 */
    --color-danger-border: #FECDD3; /* rose-200 */
    --color-danger-text: #9F1239;   /* rose-800 */
    --color-danger-solid: #E11D48;  /* rose-600 */

    --color-info-bg: #F0F9FF;       /* sky-50 */
    --color-info-border: #BAE6FD;   /* sky-200 */
    --color-info-text: #075985;     /* sky-800 */
}
```

### 2.2 Aturan Kontras Keras (Wajib Lolos WCAG AA/AAA)

| Permukaan | Warna Teks / Ikon Wajib | Rasio Kontras | Larangan |
| :--- | :--- | :---: | :--- |
| Primary Button (`bg-brand-400` / `#FACC15`) | `text-slate-900` (`#0F172A`) | **12.5 : 1 (AAA)** | **DILARANG `text-white` di atas kuning** |
| Hover Button (`bg-brand-500` / `#EAB308`) | `text-slate-900` (`#0F172A`) | **9.6 : 1 (AAA)** | **DILARANG `text-white` di atas kuning** |
| Highlight / Active Nav (`bg-brand-50` / `#FFFBEB`) | `text-slate-900` + ikon `text-amber-700` | **16.8 : 1 (AAA)** | Dilarang teks kuning pucat di atas `#FFFBEB` |
| Kartu Putih (`#FFFFFF`) & Kanvas (`#F8FAFC`) | Utama `text-slate-900`, Sekunder `text-slate-700`, Muted `text-slate-500` | **≥ 4.6 : 1 (AA+)** | Dilarang `text-slate-400` untuk teks penting |
| Tombol Hapus (`bg-rose-600` / `#E11D48`) | `text-white` (`#FFFFFF`) | **4.7 : 1 (AA)** | Khusus aksi destruktif di modal konfirmasi |

### 2.3 Pemetaan Warna Status Domain (`App\Enums\*`)

| Domain / Enum | Nilai | Kelas Badge Standar |
| :--- | :--- | :--- |
| `StudentStatus` | `Aktif` (`active`) | `bg-emerald-50 text-emerald-800 border border-emerald-200` |
| `StudentStatus` | `Selesai` (`complete`) | `bg-sky-50 text-sky-800 border border-sky-200` |
| `StudentStatus` | `Kedaluwarsa` (`expired`) | `bg-rose-50 text-rose-800 border border-rose-200` |
| `ScheduleStatus` | `Berlangsung` (`on_going`) | `bg-brand-50 text-amber-900 border border-brand-200` |
| `ScheduleStatus` | `Selesai` (`complete`) | `bg-emerald-50 text-emerald-800 border border-emerald-200` |
| `ScheduleStatus` | `Dibatalkan` (`cancelled`) | `bg-slate-100 text-slate-600 border border-slate-200 line-through` |
| `PaymentStatus` | `Disetujui` (`approved`) | `bg-emerald-50 text-emerald-800 border border-emerald-200` |
| `PaymentStatus` | `Ditolak` (`rejected`) | `bg-rose-50 text-rose-800 border border-rose-200` |
| `CarType` | `Matic` / `Manual` | `Matic`: `bg-indigo-50 text-indigo-800 border-indigo-200`<br>`Manual`: `bg-slate-100 text-slate-800 border-slate-300` |
| `Branch` | `Wirasaba` / `Margasari` / `Galuh Mas` | Pill netral `bg-slate-100 text-slate-800 border-slate-200` dengan titik warna cabang |
| **Biaya Malam** | Slot `17.00–20.00` (`+Rp 5.000`) | `bg-amber-100 text-slate-900 border border-amber-300 font-medium` |
| **Jadwal Habis** | 12/12 slot harian penuh | `bg-rose-600 text-white font-semibold` (badge tegas di header tanggal) |

---

## 3. Tipografi, Spasi, Bentuk, & Elevasi

### 3.1 Tipografi
- **Font Family:** `Instrument Sans` (sudah terkonfigurasi di `resources/css/app.css`), fallback `ui-sans-serif, system-ui, sans-serif`.
- **Angka Operasional:** Wajib memakai utility **`tabular-nums`** pada seluruh nominal Rupiah, angka KPI Dashboard, sisa kuota siswa, nomor halaman *pagination*, dan jam kalender (`07.00 - 08.00`).
- **Skala Teks Operate:**
  - Judul Halaman (`h1`): `text-xl sm:text-2xl font-bold tracking-tight text-slate-900`
  - Judul Kartu / Modal (`h2`/`h3`): `text-base sm:text-lg font-semibold text-slate-900`
  - Nilai KPI Dashboard: `text-2xl sm:text-3xl font-bold tabular-nums text-slate-900`
  - Teks Tabel & Form: `text-sm text-slate-700`
  - Header Tabel (`th`): `text-xs font-semibold uppercase tracking-wider text-slate-500`
  - Metadata / Timestamp (`created_at`): `text-xs tabular-nums text-slate-500`

### 3.2 Konsistensi Bentuk (*Shape Lock*) & Elevasi
- **Kartu & Modal:** `rounded-xl border border-slate-200 bg-white` (kartu memakai `shadow-xs`; modal memakai `shadow-xl` + *backdrop* `bg-slate-900/50 backdrop-blur-[1px]`).
- **Tombol, Input Form, Select, & Search:** `rounded-lg` dengan tinggi nyaman sentuh minimal `h-10` (`px-4 py-2` untuk tombol, `px-3 py-2` untuk input).
- **Focus Ring Konsisten:** `focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-brand-500`.
- **Badge & Avatar:** `rounded-full`.
- **Spasi:** Gunakan `gap-*` (bukan margin antar saudara). Padding halaman utama `p-4 sm:p-6 lg:p-8` dengan pembatas lebar `max-w-7xl mx-auto`.

---

## 4. Layout Shell & Responsivitas (`mobile`, `tablet`, `desktop`)

- **Desktop (`>= 1024px` / `lg`):** Sidebar kiri tetap lebar `w-64` (`bg-white border-r border-slate-200`) dengan header merek **Atma Stir** (ikon/aksen `bg-brand-400 text-slate-900`), daftar menu sesuai role, dan topbar `h-16` menampilkan judul halaman + profil pengguna + tombol Keluar.
- **Mobile & Tablet (`< 1024px`):** Sidebar menjadi *slide-over drawer* Flowbite/Alpine yang dipicu tombol hamburger di topbar.
- **Navigasi per Role:**
  - **Admin:** Dashboard, Kalender Jadwal, Pembayaran, Siswa, Paket Kursus, Armada Mobil, Manajemen Instruktur, Manajemen Admin *(dipisah total dari Instruktur)*.
  - **Instructor:** Kalender Jadwal Saya (*read-only*).
  - **Superadmin:** Log Aktivitas (*read-only*).
- **Item Navigasi Aktif:** `bg-brand-50 text-slate-900 font-semibold border-l-4 border-brand-400` (ikon `text-amber-700`). Item pasif: `text-slate-600 hover:bg-slate-50 hover:text-slate-900`.

---

## 5. Katalog Komponen Blade Terpusat (`resources/views/components/`)

Seluruh halaman wajib memakai komponen terpusat di `resources/views/components/` agar perilaku dan tampilan konsisten 100%:

### 5.1 Modal CRUD (`<x-modal>`)
- **Aturan Wajib:** Seluruh aksi **Tambah (Create)** dan **Edit (Update)** berjalan di dalam `<x-modal>`—tidak ada halaman form terpisah (`/create` atau `/edit`).
- Dikelola oleh Alpine.js (`x-show`, `x-trap`, tombol `Esc` & klik backdrop untuk menutup) dengan gaya Flowbite.
- **Auto-Reopen saat Error Validasi:** Setiap form modal membawa `<input type="hidden" name="_modal_id" value="...">`. Jika validasi server gagal, modal yang bersangkutan otomatis terbuka kembali sambil menampilkan pesan error merah (`text-xs text-rose-600 mt-1`) tepat di bawah *field* terkait.
- **Struktur Form:** Label selalu **di atas** input (`text-sm font-medium text-slate-700 mb-1.5`), dilarang memakai placeholder sebagai pengganti label.

### 5.2 Alert Konfirmasi Hapus (`<x-confirm-alert>`)
- **Aturan Wajib:** Setiap klik tombol **Hapus** di tabel atau kartu jadwal membuka modal konfirmasi merah (`bg-rose-50` ikon peringatan + judul `"Hapus Data?"` + nama item spesifik yang akan dihapus).
- Menyediakan dua tombol jelas: **"Batal"** (`bg-white border border-slate-300 text-slate-700`) dan **"Ya, Hapus"** (`bg-rose-600 hover:bg-rose-700 text-white`).

### 5.3 Notifikasi Toast (`<x-toast>`)
- **Aturan Wajib:** Muncul melayang di pojok kanan atas (`fixed top-4 right-4 z-50`) pada setiap keberhasilan maupun kegagalan operasi Create, Update, dan Delete (termasuk penolakan aturan bisnis seperti bentrok jadwal atau kuota terpakai).
- Varian **Sukses** (border & ikon `emerald-600`) dan **Gagal** (border & ikon `rose-600`), dilengkapi tombol tutup manual dan *auto-dismiss* 5 detik lewat Alpine.js.

### 5.4 Standar Tabel CRUD, Pencarian, `created_at`, & Pagination (`<x-search-toolbar>`, `<x-data-table>`, `<x-pagination>`)
Setiap halaman daftar CRUD (`Admin`, `Instructor`, `Student`, `Payment`, `Packet`, `Car`, `ActivityLog`) wajib memiliki:
1. **Toolbar Atas (`<x-search-toolbar>`):** Input pencarian (*search*) dengan ikon kaca pembesar + filter kontekstual (cabang/status) + tombol aksi primer kuning **"Tambah ..."** (`bg-brand-400 hover:bg-brand-500 text-slate-900 font-semibold`) yang membuka modal Create *(kecuali Student yang tidak punya tombol Tambah, dan Superadmin Log Aktivitas yang read-only)*.
2. **Tabel Responsif (`<x-data-table>`):** Dibungkus `overflow-x-auto rounded-xl border border-slate-200 bg-white`, header `bg-slate-50`, baris hover `hover:bg-brand-50/40`, **wajib menampilkan kolom `Dibuat Pada` (`created_at` berformat `14 Des 2026, 17:00 WIB`)**, dan *empty state* bahasa Indonesia yang jelas saat hasil pencarian kosong.
3. **Pagination dengan Ketik Halaman Langsung (`<x-pagination>`):**
   - Kiri: Info jumlah data (`"Menampilkan 1–10 dari 100 data"`).
   - Kanan: Tombol `Sebelumnya`, nomor halaman aktif (`bg-brand-400 text-slate-900 font-semibold`), tombol `Berikutnya`, **serta form mini `"Halaman [___] dari N" + tombol "Buka"`** (`<input type="number" min="1" max="N">`) yang mempertahankan seluruh *query string* aktif (`search`, filter cabang, filter status) saat ditekan Enter atau diklik.

### 5.5 Kalender Jadwal (`<x-schedule-calendar>`)
- **Tab Cabang (khusus Admin):** `Wirasaba`, `Margasari`, `Galuh Mas` dengan tab aktif bergaris bawah & highlight `brand-400` / `brand-50`.
- **Navigasi Tanggal:** Tombol minggu/hari sebelumnya, **"Hari Ini"**, minggu/hari berikutnya, dan *date picker*.
- **Struktur Slot Tetap:**
  - 12 baris slot aktif `07.00 - 08.00` s/d `19.00 - 20.00` dengan **baris `12.00 - 13.00` terkunci berlabel `"Jam Istirahat"`** (`bg-slate-100 text-slate-500`).
  - 3 baris terakhir (`17.00 - 18.00`, `18.00 - 19.00`, `19.00 - 20.00`) diberi penanda halus **`Malam (+Rp 5.000)`** (`bg-brand-50/60`).
  - Header tanggal menampilkan badge merah **"Jadwal Habis"** bila ke-12 slot aktif pada tanggal tersebut penuh secara global; slot penuh menampilkan label *"Slot Penuh"*.
  - Setiap sel slot menampung kartu jadwal paralel (nama siswa, instruktur, mobil + plat nomor, badge status, dan badge cabang pada tampilan Instruktur).
- **Responsif Mobile:** Grid 7 hari pada desktop/tablet otomatis beralih menjadi *day-strip* pemilih tanggal + daftar vertikal 12 slot jam pada layar `< 768px`.
- **Mode `:readonly="true"`:** Menyembunyikan tombol tambah/edit/hapus khusus halaman **Instructor**.

---

## 6. Standar Copywriting Bahasa Indonesia

- **Tombol Utama:** `"Tambah Paket"`, `"Tambah Mobil"`, `"Catat Pembayaran"`, `"Tambah Jadwal"`, `"Simpan Perubahan"`, `"Ekspor Excel (.xlsx)"`.
- **Tombol Sekunder & Destruktif:** `"Batal"`, `"Tutup"`, `"Edit"`, `"Hapus"`, `"Ya, Hapus"`, `"Reset Filter"`.
- **Format Nilai:**
  - Mata Uang: `Rp 850.000` (tanpa desimal `,00`, pemisah ribuan titik).
  - Waktu: `14 Des 2026, 17:00 WIB` (`Asia/Jakarta`).
  - Nomor Plat: Huruf kapital (`T 1001 AS`).
- **Pesan Toast Standar:**
  - Sukses: `"Data paket berhasil ditambahkan."`, `"Jadwal berhasil diperbarui."`, `"Data mobil berhasil dihapus."`
  - Gagal Bisnis: `"Instruktur atau mobil sudah terjadwal di jam yang sama."`, `"Pembayaran tidak dapat dihapus karena kuota paket sudah digunakan."`
