# Rancangan Database Washlog

Dokumen ini menjelaskan rancangan awal sembilan tabel inti pada [schema.sql](schema.sql). SQL ditujukan untuk MySQL 8.0+ dengan InnoDB dan `utf8mb4`. Ini adalah bahan tinjauan, bukan migration, dan belum diterapkan ke database.

## Tabel dan fungsi

| Tabel | Fungsi |
| --- | --- |
| `users` | Akun untuk owner, kasir, dan pelanggan. Nomor HP menjadi identitas login yang unik; `role` membatasi jenis akun. `deleted_at` mendukung soft delete. |
| `customers` | Profil pelanggan yang dipakai pada pesanan. `user_id` opsional menghubungkan profil ke akun pelanggan; profil tanpa akun dapat dipakai untuk pelanggan yang dicatat kasir. |
| `services` | Daftar layanan dan tarif saat ini, dengan satuan kg, item, atau paket serta penanda aktif. |
| `orders` | Ringkasan pesanan: pelanggan, pembuat pesanan, status terkini, tanggal, subtotal, diskon, dan total. Nomor pesanan unik. Mendukung soft delete. |
| `order_items` | Rincian layanan dan kuantitas tiap pesanan. Nama layanan, satuan, dan harga disalin sebagai snapshot agar riwayat tetap terbaca setelah tarif layanan berubah. |
| `payments` | Catatan pembayaran per pesanan, termasuk nominal, metode, status, waktu, dan kasir penerima. Mendukung pembayaran bertahap dan soft delete. |
| `order_status_histories` | Jejak transisi status pesanan, pelaku perubahan, waktu, serta catatan. Status sekarang tetap tersedia langsung pada `orders` untuk pencarian daftar pesanan. |
| `expenses` | Pengeluaran operasional, kategori, tanggal, nominal, catatan, dan pengguna pencatat. |
| `settings` | Pasangan key-value untuk konfigurasi bisnis yang dapat diubah, dengan key unik. |

## Hubungan

- `users` memiliki nol atau satu profil `customers`; `customers.user_id` unik dan nullable.
- `customers` memiliki banyak `orders`; satu order wajib merujuk ke satu pelanggan.
- `users` dapat membuat banyak `orders`, mencatat banyak `payments`, mengubah banyak status, dan mencatat banyak `expenses`. Referensi pelaku nullable agar catatan tetap tersimpan bila akun dihapus permanen.
- `orders` memiliki banyak `order_items`, banyak `payments`, dan banyak `order_status_histories`.
- `services` dapat muncul di banyak `order_items`. Referensi layanan pada item nullable dan snapshot tetap menyimpan rincian saat layanan dihapus permanen.

## Alasan struktur

- `users.phone` diberi unique constraint sebagai identitas login yang konsisten. Email bersifat opsional dan unik bila diisi.
- Role disimpan di kolom `ENUM` agar nilai yang tersimpan terbatas pada `owner`, `kasir`, dan `pelanggan`. Pendaftaran publik tetap harus menetapkan role pelanggan pada lapisan aplikasi.
- Nilai uang memakai `DECIMAL(12,2)` agar perhitungan rupiah tidak memakai floating point. Kuantitas memakai `DECIMAL(10,3)` untuk berat dalam kg hingga gram; `unit` menyatakan interpretasi kuantitas.
- Item menyimpan snapshot harga dan nama layanan. `orders.subtotal`, `discount_amount`, dan `total_amount` menyimpan ringkasan transaksi; aplikasi harus menghitung dan menjaga konsistensinya dari item.
- Foreign key memakai `RESTRICT` untuk mencegah penghapusan pelanggan yang masih punya pesanan dan pesanan yang masih punya pembayaran. Rincian item dan riwayat status mengikuti umur pesanan melalui `CASCADE`.
- `deleted_at` hanya ditambahkan pada akun, pesanan, dan pembayaran yang membutuhkan soft delete sesuai lingkup fondasi. Untuk layanan, gunakan `is_active` agar layanan lama tidak dipilih untuk order baru.
- Tabel Laravel untuk cache, job, session, dan reset password tidak termasuk sembilan tabel bisnis ini. Migration bawaan proyek tetap dipertahankan.

## Catatan sebelum implementasi

1. Konfirmasi apakah daftar status, metode pembayaran, dan satuan layanan sudah sesuai aturan operasional laundry.
2. Untuk membuat migration, enum SQL perlu diterjemahkan dengan cermat ke API schema Laravel yang terpasang.
3. Proyek saat ini memakai MySQL menurut konfigurasi `.env`; database yang ada tidak diubah saat dokumen ini dibuat.
