# Washlog

Washlog membantu usaha laundry mencatat pesanan, mengikuti pengerjaan, mencatat pembayaran, dan meninjau arus kas. Aplikasi ini dikembangkan sebagai final project SKL Politeknik IDN Bogor.

## Alur pengguna

| Role | Pekerjaan utama |
| --- | --- |
| Owner | Mengelola layanan, pelanggan, dan akun kasir. Meninjau dashboard, mencatat dan mengoreksi pengeluaran, melihat laporan, dan memeriksa prediksi pesanan tujuh hari. |
| Kasir | Memilih pelanggan dan layanan, membuat atau mengedit pesanan, memperbarui status, mencatat pembayaran sebagian atau pelunasan, mencari riwayat, dan mencetak nota. |
| Pelanggan | Mendaftar dengan email, memantau pesanan dan status pembayaran, membaca notifikasi, memperbarui profil, serta bertanya melalui chatbot FAQ. |

Status reguler bergerak dari diterima, diproses, siap diambil, hingga selesai saat pelanggan mengambil pesanan. Pesanan selesai yang belum lunas tetap bisa ditemukan dan dilunasi melalui riwayat kasir. Owner dapat memverifikasi akun tujuan dan nota sebelum menautkan riwayat pelanggan lepas. Pembayaran dicatat oleh kasir setelah dikonfirmasi secara operasional.

## Stack dan arsitektur

- Laravel 13, Livewire 4, Blade, Eloquent, dan MySQL. PHP produksi minimum **8.4.1** berdasarkan dependensi terkunci. Pakai PHP 64-bit untuk perhitungan nominal integer. PHP 8.5 digunakan saat pengujian.
- Tailwind CSS 4, Vite 8, dan SweetAlert2. Vite membutuhkan Node.js **20.19+ pada cabang 20** atau **22.12+**. Gunakan Composer 2.
- Siapkan `pdo_mysql`, OpenSSL, DOM/XML, Fileinfo, Mbstring, dan ekstensi lain yang dilaporkan `composer check-platform-reqs --lock`. Aktifkan `pdo_sqlite` untuk suite SQLite.
- Rute ada di `routes/web.php`. Halaman dan aksi interaktif ada di `app/Livewire` dan `resources/views`. Logika transaksi, laporan, dan prediksi ada di `app/Services`. Migration adalah sumber skema yang dijalankan. [Rancangan database](docs/database-design.md)

Nilai dan unit layanan disimpan sebagai snapshot pada item pesanan. Satu pengiriman form pesanan atau pembayaran memiliki identitas persisten. Laporan membedakan nilai pesanan tercatat, kas yang benar-benar diterima, tagihan, dan biaya. Arus kas bersih adalah kas diterima dikurangi pengeluaran pada periode WIB.

## Pengembangan lokal dengan Herd

1. Sediakan database MySQL **khusus lokal**. Pada checkout baru, salin `.env.example` ke `.env`. Pertahankan file yang sudah ada jika sedang mengerjakan instalasi lama.
2. Isi pengaturan `DB_CONNECTION=mysql`, host, port, nama database lokal, dan kredensial lokal melalui `.env`. Gunakan URL Herd untuk `APP_URL`.
3. Jalankan perintah berikut. Jalankan `key:generate` sekali pada instalasi lokal baru.

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate
   npm ci
   npm run build
   ```

4. Buka situs Herd. Untuk HMR, jalankan `npm run dev`. Akun demo opsional dapat disiapkan melalui seeder proyek pada database lokal kosong. `php artisan washlog:demo-accounts` menyediakan pengelolaan akun demo di lingkungan lokal.
5. Untuk chatbot eksternal opsional, isi `GROQ_API_KEY` dan `GROQ_MODEL`. FAQ katalog tetap dapat dijawab lokal. Fallback eksternal menerima kata kunci laundry terbatas ketika konfigurasi aktif.

## Pengujian dan demo

`phpunit.xml` memakai SQLite in-memory secara default. Periksa environment yang diwariskan shell serta cache konfigurasi sebelum menjalankan suite. Tes feature menggunakan `RefreshDatabase`, sehingga MySQL harus berupa instance dan database khusus pengujian.

```bash
php vendor/bin/pest --compact
php vendor/bin/pint --dirty --format agent
npm run build
composer audit --locked
npm audit
```

Demo mentor dapat memakai tiga akun staging. Owner menyiapkan tarif. Kasir memasukkan pesanan, pembayaran sebagian, dan perubahan status. Pelanggan memeriksa tracking dan notifikasi. Kasir melunasi dan mencetak nota. Owner mencatat biaya lalu mencocokkan ringkasan kas. Pada prediksi, jelaskan pembagian waktu latih/uji, MAE, pembanding historis, dan perbedaan mode demo sintetis dengan data operasional. [Laporan verifikasi dan prosedur HostData](docs/final-audit-report.md)

## Panduan Deploy Production

1. Pada instalasi baru di server, salin `.env.production.example` ke `.env`, lalu isi `APP_URL` dengan domain produksi dan lengkapi kredensial database. Untuk rilis berikutnya, gunakan `.env` produksi yang sudah ada.
2. **HTTPS wajib.** Arahkan document root ke `public/`, pasang sertifikat TLS yang valid, dan alihkan HTTP ke HTTPS. Pertahankan `SESSION_SECURE_COOKIE=true`.
3. Jalankan perintah berikut di server tujuan. Jalankan `php artisan key:generate` sekali pada instalasi baru saat `APP_KEY` masih kosong. Pada rilis berikutnya, pertahankan kunci yang sudah digunakan.

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force
   npm ci
   npm run build
   php artisan optimize
   ```

## Update HostData dan pemulihan

Washlog sudah memiliki deployment HostData. Perbarui melalui rilis yang disetujui dengan backup aplikasi dan database, uji pemulihan terisolasi, aset produksi yang cocok, dan migration incremental. Pertahankan `.env` hosting, `APP_KEY`, serta akun yang sudah tersedia. Pastikan document root menuju `public/`. Untuk rollback aplikasi, pulihkan source dan aset dari rilis yang sama, kemudian bangun ulang cache. Pertahankan skema aditif saat hanya mengembalikan versi aplikasi agar metadata transaksi baru tetap tersedia. [Langkah update dan rollback](docs/final-audit-report.md)

## Pemecahan masalah

| Gejala | Pemeriksaan |
| --- | --- |
| MySQL menolak sambungan | Cek layanan, host, port, izin akun, dan `php artisan migrate:status` pada lingkungan tujuan yang sudah dipastikan. |
| Vite manifest hilang atau aset 404 | Jalankan build lalu cocokkan manifest dengan isi `public/build`. Periksa apakah file `public/hot` tertinggal pada rilis. |
| Livewire mengembalikan 419 | Muat ulang halaman. Periksa HTTPS, domain cookie, session driver, dan cache konfigurasi jika berulang. |
| Hosting menolak dependensi | Periksa PHP CLI dan PHP web, lalu jalankan `composer check-platform-reqs --lock --no-dev`. |
| Owner gagal menonaktifkan kasir | Selesaikan pesanan aktif dan lunasi tagihan yang masih menjadi tanggung jawab kasir tersebut. |
