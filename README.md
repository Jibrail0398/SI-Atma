# SI-Atma — Sistem Informasi Atma Stir

**SI-Atma** adalah aplikasi web internal untuk mengelola operasional dan administrasi lembaga kursus mengemudi mobil **Atma Stir** yang beroperasi di tiga cabang (**Wirasaba**, **Margasari**, dan **Galuh Mas**).

Sistem ini dirancang untuk memastikan integritas data antara transaksi pembayaran paket, kuota pertemuan siswa, penjadwalan sesi latihan lintas cabang tanpa bentrok (*anti double-booking*), rekapitulasi keuangan (termasuk biaya tambahan sesi malam), serta pencatatan jejak audit (*activity logs*). 

---


## Tech Stack

- **Backend:** PHP `^8.3` (dikembangkan pada PHP `8.5`), [Laravel 13](https://laravel.com) (`^13.17`)
- **Frontend:** Blade Templates, [Tailwind CSS v4](https://tailwindcss.com) (`@tailwindcss/vite`), [Flowbite v5](https://flowbite.com), [Alpine.js v3](https://alpinejs.dev), Vite v8
- **Database:** MySQL (`si_atma`) untuk operasional; SQLite (`:memory:`) untuk *automated testing*
- **Ekspor Laporan:** [OpenSpout v5](https://github.com/openspout/openspout) (`openspout/openspout`) untuk pembuatan laporan `.xlsx`
- **Testing & Tooling:** [Pest v5](https://pestphp.com), Laravel Pint, Laravel Pail, Laravel Boost

