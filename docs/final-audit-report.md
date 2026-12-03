# Audit akhir Washlog

**26 November 2026 · Final Project SKL Politeknik IDN Bogor**

## A. Ringkasan eksekutif

Audit awal mencatat 302 tes lulus dan memberi skor 72,65/100. Prioritas rilis saat itu adalah harga historis, risiko order ganda, pesanan yang tertahan saat kasir nonaktif, serta kurangnya alur pengeluaran dan riwayat transaksi.

Versi lokal kini mempertahankan snapshot transaksi saat edit, menyimpan identitas pengiriman di database, dan melindungi kasir yang masih punya kewajiban transaksi dari penonaktifan. Owner bisa mencatat serta mengoreksi pengeluaran. Kasir dapat mencari transaksi final. Pelanggan dapat melihat status pembayaran dan menerima akses ke riwayat profil lama setelah verifikasi owner.

Washlog telah dideploy ke HostData sebelumnya. Perubahan di laporan ini tersedia secara lokal. Akses konfigurasi akun HostData, data transaksi produksi, dan persetujuan rilis belum tersedia pada pengerjaan ini.

## B. Perbandingan nilai

| Area | Bobot | Awal | Akhir | Perubahan | Dasar |
| --- | ---: | ---: | ---: | ---: | --- |
| Kelengkapan fungsional | 25% | 77 | 94 | +17 | Pesanan, pembayaran, riwayat, penonaktifan, pengeluaran, dan hak akses tercakup. |
| UI/UX dan aksesibilitas | 20% | 70 | 90 | +20 | Perbaikan dari hasil Playwright dan axe. Pembaca layar dan perangkat fisik belum diperiksa. |
| Keamanan | 25% | 77 | 88 | +11 | Guard role, header dasar, pengaturan sesi, dan pembatasan data Groq. Konfigurasi HostData masih perlu diperiksa. |
| Integritas database | 10% | 73 | 95 | +22 | Snapshot, kunci unik, perhitungan nominal, dan dua proses serentak diuji pada MySQL terisolasi. |
| Kualitas kode | 5% | 81 | 91 | +10 | Pint, regresi, dokumentasi, dan migration incremental. |
| Performa | 5% | 72 | 88 | +16 | Pemilihan pelanggan dibatasi, hitungan antrean diagregasi, dan median waktu laporan sintetis membaik. |
| Kesiapan produksi | 10% | 52 | 77 | +25 | Build dan cache lokal siap. Kendali rilis, verifikasi hosting, dan pemulihan backup produksi masih terbuka. |
| **Total berbobot** | **100%** | **72,65** | **89,65** | **+17,00** | Rubrik audit teknis sebelumnya. Rubrik resmi mentor belum tersedia. |

## C. Penyelesaian temuan audit

| ID | Status | Perubahan dan bukti |
| --- | --- | --- |
| DB-01 | Diperbaiki | Edit mempertahankan tarif, nama, satuan, dan catatan item lama. Tarif katalog berlaku untuk layanan baru. Regresi mencakup perubahan kuantitas, tarif, dan layanan yang sudah terarsip. |
| DB-02 | Diperbaiki | Order dan pembayaran memakai UUID, sidik payload, indeks unik dan transaksi. Pengiriman identik mengembalikan catatan sebelumnya. Payload berbeda ditolak. Pengujian dua proses MySQL menghasilkan satu order untuk pengiriman yang sama, satu pembayaran untuk kunci yang sama, dan penolakan pembayaran yang akan melebihi sisa tagihan. |
| FUN-01 | Diperbaiki | Owner mendapat pesan jika kasir masih memiliki pekerjaan atau tagihan. Solusi yang dipilih adalah menyelesaikan pekerjaan atau tagihan sebelum penonaktifan. Uji memakai dua kasir dan memeriksa bahwa identitas pembuat pesanan tetap tersimpan. |
| FUN-02 | Diperbaiki | Owner dapat mencatat, mencari, memfilter periode, dan mengoreksi biaya dengan riwayat nilai sebelumnya. Laporan menampilkan arus kas bersih dari kas diterima dikurangi biaya. |
| FUN-03 | Diperbaiki | Kasir dapat mencari dan memfilter transaksi sendiri, termasuk pesanan final, serta membuka nota. Owner menautkan riwayat dari profil lepas setelah memeriksa nota, identitas, akun tujuan, dan melakukan autentikasi ulang. Pengujian membuktikan akun lain tetap ditolak. |
| SEC-01 | Diperbaiki lokal, hosting belum diverifikasi | Header app mencakup proteksi frame, MIME sniffing, referrer policy, dan CSP dasar. HSTS bersifat opt-in dan hanya pada permintaan HTTPS. Simulasi produksi tidak menampilkan rute pengembangan. |
| SEC-02 | Diperbaiki | FAQ memakai katalog lokal terlebih dahulu. Permintaan yang terlihat memuat pengenal atau kredensial ditangani lokal. Groq hanya menerima kata kunci dari daftar tetap dan pengenal layanan publik. HTTP fake memeriksa payload. |
| UX-01 | Diperbaiki pada cakupan audit | Warna teks dan permukaan interaktif menggunakan biru lebih gelap. Warna aksen merek tetap dipakai. |
| UX-02 | Diperbaiki pada cakupan audit | Pesan validasi terhubung dengan input, form mendukung fokus kesalahan, dan area gulir grafik atau tabel dapat difokuskan. Navigasi layar kecil, Escape, dan perilaku dialog diperiksa pada alur browser. |
| PERF-01 | Perbaikan terukur, target LCP masih terbuka | Daftar pelanggan dibatasi hingga 30 hasil plus pilihan saat ini. Antrean memakai satu agregat status. Laporan mengagregasi saldo dan biaya di database, membaca pembayaran dalam batch, dan mempertahankan batas 366 hari. Beranda memuat skrip sekitar 4,8 kB sebelum kompresi. Paket animasi tambahan hanya dimuat pada layar yang lebih lebar dan ketika pengguna mengizinkan gerakan. |
| DOC-01 | Diperbaiki | README menjelaskan alur akun, instalasi, kebutuhan aktual PHP, demo, dan update HostData. Rancangan database telah diselaraskan dengan login berbasis email. |

## D. Perubahan source code

- `app/Services/OrderWorkflow.php`, `OrderPaymentManager.php`, serta komponen order kasir menangani snapshot, idempotensi, dan perhitungan pembayaran. Lock pada akun kasir menyelaraskan pembuatan order dengan penonaktifan, sementara lock pada order menyelaraskan pencatatan pembayaran dan status.
- `app/Livewire/Owner/Expenses/Index.php` dan tampilan pengeluaran menyediakan pencatatan dan koreksi dengan pemeriksaan perubahan serentak. `OwnerReportManager.php` menjalankan agregasi laporan.
- `app/Livewire/Customers/Show.php` dan `CustomerManagement.php` menangani verifikasi riwayat. Scope pada model `Customer` dipakai bersama oleh daftar, detail tracking, dan notifikasi. ID pelanggan asli pada pesanan dipertahankan.
- `app/Http/Middleware/SecurityHeaders.php`, konfigurasi sesi, dan komponen chatbot menangani kebijakan header, cookie, dan keluaran ke penyedia eksternal.
- Template Blade, CSS, dan JavaScript memperbaiki kontras, overflow, navigasi, fokus validasi, serta halaman error publik.
- Dua migration aditif menambahkan identitas pengiriman, metadata tautan riwayat, dan catatan koreksi. Seluruh kolom baru menerima nilai null untuk baris lama.

## E. Hasil pengujian

- Baseline mencatat **302 tes lulus dan 1.626 assertion** pada SQLite in-memory.
- Suite akhir mencatat **311 tes lulus, 0 gagal, dan 1.698 assertion** pada SQLite. Seluruh suite juga lulus dengan angka yang sama pada MySQL 8.4.7 terisolasi.
- Uji konkurensi MySQL 8.4.7 melepas dua proses pada waktu yang sama. Pengiriman order dengan identitas yang sama menghasilkan satu order, satu item, dan satu status awal. Pembayaran ulang menghasilkan ID yang sama. Dua pembayaran berikutnya bersaing atas saldo yang sama. Tepat satu tercatat dan saldo akhirnya nol.
- Skema MySQL lama dengan fixture pesanan dan pembayaran berhasil di-upgrade, di-rollback, dan di-upgrade ulang. Nomor dan nominal baris lama tetap sama.
- Uji Playwright memakai Chrome headless dan MySQL terisolasi. **23 halaman × 8 lebar** menghasilkan 184 tangkapan layar pada tinggi 900 px. Run akhir melaporkan **0 overflow horizontal tingkat halaman, 0 error konsol/jaringan tidak tertangani, dan 0 temuan axe** pada cakupan aturan yang dijalankan di 375 px. Skenario mencakup registrasi, login dan logout tiga role, tambah layanan, order, pembayaran sebagian dan lunas, pemicu cetak nota, notifikasi, koreksi pengeluaran, fokus error, dan Escape pada dialog. Bukti ada di `storage/app/private/washlog-evidence/`. Pencetak fisik dan pembaca layar belum diuji.
- Lighthouse **13.6.0** dengan simulasi perangkat seluler mengukur beranda setelah pemisahan aset. Profil pengujian memberi **95 Performance, 100 Accessibility, 100 Best Practices, dan 100 SEO**, dengan LCP **2,97 detik**, CLS **0**, dan TBT **27 ms**. Profil produksi lokal dengan cache konfigurasi, rute, dan view memberi **96/100/100/100**, LCP **2,71 detik**, CLS **0**, dan TBT **37 ms**. Pada profil produksi lokal, dashboard owner setelah login mendapat **100 Performance, 100 Accessibility, dan 100 Best Practices**, dengan LCP **0,86 detik**, CLS **0**, dan TBT **32 ms**. Target Performance minimum 90 tercapai. LCP beranda masih di atas target 2,5 detik. INP lapangan belum tersedia.
- Uji performa laporan memakai 360 order dan 360 pembayaran sintetis. Median tujuh iterasi setelah pemanasan pada dataset dan instance yang sama turun dari **74,26 ms menjadi 43,39 ms**. Jumlah order, nilai pesanan, kas diterima, dan tagihan sama pada kedua versi. Hasil ini mengukur metode laporan pada satu workload lokal.
- Mode prediksi sintetis memakai 180 hari dan 36 sampel evaluasi kronologis. MAE Ridge **2,68** dan MAE rerata tujuh hari **2,53 order per hari**. Baseline lebih baik pada fixture ini. Hasil simulasi terbatas pada dataset tersebut.
- Build Vite, Pint, persyaratan platform PHP lokal, cache konfigurasi, cache rute, dan cache Blade lulus. Audit Composer dan npm tidak melaporkan advisori pada saat pemeriksaan.

## F. HostData

### Persiapan dan backup

1. Catat versi aplikasi aktif dan identifikasi direktori rilis, nama database, document root, versi PHP web dan CLI, serta driver sesi dan cache pada panel HostData. Cocokkan PHP **8.4.1+** dan ekstensi dengan `composer check-platform-reqs --lock --no-dev`. Uji juga versi MySQL atau MariaDB paket tersebut di staging.
2. Buat arsip source, aset, dan berkas aplikasi dari versi aktif. Simpan backup `.env` secara privat sebagai bagian dari pemulihan konfigurasi. Ekspor database produksi lewat fasilitas yang disediakan paket. Catat waktu ekspor, gunakan akses terbatas, dan pastikan file dapat dibaca.
3. Pulihkan backup pada database terisolasi. Periksa login, jumlah baris utama, histori, nota, saldo pembayaran, dan contoh laporan sebelum menjadwalkan update. Gunakan salinan data sesuai akses yang diizinkan.
4. Siapkan paket rilis dari source yang ditinjau. Sertakan `app/`, `bootstrap/`, `config/`, `routes/`, aturan `public/`, view, migration, file manifest, dan `public/build/` yang dihasilkan bersama. Jangan ikutkan cache audit, screenshot, akun sintetis, database lokal, atau `.env` lokal.

### Update setelah persetujuan

1. Siapkan staging atau direktori rilis terpisah. Jalankan `composer install --no-dev --prefer-dist --optimize-autoloader`. Bangun aset dengan `npm ci` dan `npm run build` di mesin build apabila paket hosting tidak menyediakan Node. Upload satu paket aset dengan manifest yang cocok.
2. Periksa pengaturan `APP_ENV=production`, `APP_DEBUG=false`, URL domain HTTPS aktif, `SESSION_SECURE_COOKIE=true`, `HttpOnly`, `SameSite=Lax`, document root `public/`, serta hak tulis `storage/` dan `bootstrap/cache/`. Aktifkan `APP_HSTS=true` setelah akses HTTPS, redirect, dan identifikasi protokol di belakang proxy terverifikasi.
3. Pada jadwal pemeliharaan, hentikan mutasi aplikasi melalui mode maintenance atau fasilitas panel. Periksa `php artisan migrate:status` dan SQL perubahan melalui `php artisan migrate --pretend`. Terapkan kedua migration berikut dengan `php artisan migrate --force` setelah database tujuan dan backup dikonfirmasi.
   - `2026_11_25_171740_add_submission_keys_to_orders_and_payments.php`
   - `2026_11_25_172111_add_audit_fields_to_customers_and_expenses.php`
4. Aktifkan rilis, bersihkan cache rilis, lalu jalankan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`. Pastikan pekerjaan cache dilakukan pada release dan PHP yang benar.
5. Lakukan smoke test terhadap beranda, login tiga role, aset dan request Livewire, detail/nota, laporan, serta akses terbatas dari masing-masing role. Uji mutasi memakai data staging atau data uji yang memang disetujui. Periksa status HTTPS, cookie, CSP, rute pengembangan dan log. Buka kembali trafik setelah pemeriksaan.
6. Bila paket tanpa SSH, siapkan artefak Composer dan Vite dari mesin yang kompatibel. Gunakan File Manager untuk mengunggah rilis ke luar document root dan arahkan document root domain ke `public/` rilis. Atur migrasi dan refresh cache melalui terminal panel atau dukungan HostData yang diotorisasi.

### Rollback

1. Jika rilis gagal, batasi mutasi. Simpan log dan ambil salinan database keadaan terbaru sebelum pemulihan.
2. Kembalikan source dan `public/build` dari versi sebelumnya sebagai satu paket. Arahkan document root kembali ke rilis itu, bangun ulang cache, dan uji tiga role. Pertahankan skema aditif agar UUID pengiriman, tautan riwayat, dan jejak koreksi tidak hilang.
3. Jika skema atau data perlu dikembalikan, lakukan rekonsiliasi transaksi setelah waktu backup dan uji pemulihan pada lingkungan terisolasi. Memulihkan backup lama dapat menghilangkan transaksi yang lebih baru. Perubahan database produksi membutuhkan persetujuan eksplisit.

## G. Checklist penilaian mentor

1. **Owner** masuk, buka ringkasan, periksa tarif, pelanggan, dan kasir. Siapkan satu layanan demo aktif.
2. **Kasir** cari pelanggan, pilih layanan, dan buat pesanan. Cocokkan nominal. Ubah tarif katalog, lalu edit catatan order lama untuk memperlihatkan bahwa snapshot tetap memakai harga awal.
3. **Kasir** catat pembayaran sebagian dan buka nota. **Pelanggan** masuk untuk melihat order, status bayar, dan notifikasi saat status berubah. Tunjukkan akun lain tidak dapat membuka transaksi tersebut.
4. **Kasir** lunasi, selesaikan order, lalu temukan kembali lewat filter riwayat. **Owner** catat pengeluaran, lakukan satu koreksi, dan cocokkan biaya serta arus kas bersih dengan pembayaran.
5. **Owner** buka prediksi. Tunjukkan tujuh hasil, mode statistik pada data terbatas, dan mode sintetis untuk menjelaskan evaluasi kronologis. Tutup demo dengan logout untuk ketiga role.

## H. Putusan akhir

| Area | Status |
| --- | --- |
| Functional Readiness | READY untuk skenario demo teruji |
| UI/UX Readiness | READY untuk cakupan browser yang diuji |
| Security Readiness | READY pada kontrol lokal yang diuji |
| Database Readiness | READY pada MySQL 8.4.7 terisolasi |
| Performance Readiness | NOT READY untuk target LCP beranda. INP lapangan berstatus NOT VERIFIED. |
| SKL Readiness | READY untuk demo lokal atau staging dengan fixture yang disiapkan |
| Production Readiness | NOT VERIFIED untuk rilis terbaru pada paket HostData aktif |
| Final Score | **89,65/100** |

Pemeriksaan HostData, uji pemulihan backup produksi, dan data lapangan INP membutuhkan akses atau waktu di luar staging lokal. LCP perlu diukur kembali pada rilis staging dengan konfigurasi server yang sebanding. Status SKL mengacu pada checklist teknis proyek yang tersedia.
