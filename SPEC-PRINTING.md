# SPEC.md - PrintHub (Sistem Informasi Pengelolaan Pesanan, File Cetak, dan Stok Bahan Printing)


## 1. Ringkasan

Aplikasi web untuk usaha printing: pelanggan memesan cetak (dokumen, fotokopi, banner, stiker, kartu nama, undangan), mengunggah file, melihat harga yang dihitung otomatis, membayar, dan memantau status. Admin mengelola katalog, pesanan, verifikasi pembayaran, dan stok bahan.

Arsitektur: **6 microservices + 1 frontend**, masing-masing proyek Laravel sendiri dengan database sendiri, berkomunikasi lewat REST API (JSON). Bahasa antarmuka: Bahasa Indonesia.

## 2. Aturan Microservices (WAJIB)

1. Tiap layanan adalah proyek Laravel terpisah, bisa dijalankan sendiri (port berbeda).
2. Tiap layanan hanya mengakses **databasenya sendiri**. DILARANG query atau join ke database layanan lain.
3. Relasi antar layanan hanya berupa ID (angka) yang disimpan sebagai kolom biasa tanpa foreign key. Data layanan lain diambil lewat API.
4. Data yang harus tetap konsisten (nama produk, harga) **disalin (snapshot)** ke tabel pemanggil saat transaksi dibuat.
5. Jika layanan yang dipanggil mati atau timeout (5 detik), kembalikan HTTP 503 dengan pesan jelas. Jangan crash.
6. Hanya `web-frontend` yang dipanggil oleh browser. Layanan lain tidak punya tampilan, hanya API.

## 3. Tech Stack dan Port

| Komponen | Pilihan |
|---|---|
| Framework | Laravel (versi terpasang), PHP 8.2+, mode API (`routes/api.php`) |
| Database | MySQL (Laragon), satu database per layanan |
| Autentikasi | JWT (HS256) memakai paket `firebase/php-jwt`. Sanctum TIDAK dipakai |
| HTTP antar layanan | Laravel `Http` client, timeout 5 detik |
| Frontend | Laravel + Blade + Tailwind CSS + Alpine.js, font Poppins |
| Penyimpanan file | Storage lokal di `file-service` |

| Layanan | Folder | Port | Database |
|---|---|---|---|
| Frontend | `web-frontend` | 8000 | (tanpa database bisnis, session file) |
| Auth & Pengguna | `auth-service` | 8001 | `print_auth` |
| Katalog & Harga | `catalog-service` | 8002 | `print_catalog` |
| Pesanan | `order-service` | 8003 | `print_order` |
| File & Dokumen | `file-service` | 8004 | `print_file` |
| Pembayaran | `payment-service` | 8005 | `print_payment` |
| Stok Bahan | `stock-service` | 8006 | `print_stock` |

Docker TIDAK wajib. Jalankan dengan `php artisan serve --port=PORT` per layanan, atau skrip `start-all.bat`.

## 4. Konvensi API (berlaku di semua layanan)

**Format respons JSON:**
```json
{ "success": true, "message": "OK", "data": {} }
```
Error:
```json
{ "success": false, "message": "Pesan error", "errors": { "field": ["pesan"] } }
```
Kode HTTP: 200, 201, 401 (token tidak ada/salah), 403 (peran tidak cukup atau bukan pemilik), 404, 422 (validasi atau aturan bisnis), 503 (layanan lain mati).

**JWT:** diterbitkan `auth-service`. Payload: `sub` (user id), `name`, `role` (`admin` atau `pelanggan`), `iat`, `exp` (8 jam). Semua layanan memvalidasi token dengan `JWT_SECRET` yang **sama** di `.env` (tanpa memanggil auth-service). Header: `Authorization: Bearer <token>`.

**Middleware bersama** (salin ke tiap layanan): `JwtAuth` (validasi token, simpan `sub` dan `role` di request), `RoleMiddleware` (alias `role:admin`).

**Panggilan antar layanan tanpa token pengguna:** header `X-Service-Key: <INTERNAL_KEY>` (nilai sama di semua `.env`), rute dengan prefix `/internal/*`, ditolak 401 bila key salah. Rute `/internal/*` tidak boleh diakses browser lewat frontend.

**.env tiap layanan** berisi: `DB_DATABASE`, `JWT_SECRET`, `INTERNAL_KEY`, dan URL layanan yang dipanggil, contoh `CATALOG_URL=http://127.0.0.1:8002`.

## 5. Spesifikasi Layanan

### 5.1 auth-service (port 8001)

**Tabel `users`:** `id`, `name`, `email` (unik), `no_hp`, `password` (hash), `role` (enum: admin, pelanggan; default pelanggan), timestamps.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/register` | publik | Daftar sebagai pelanggan |
| POST | `/api/login` | publik | Mengembalikan `token` dan data user |
| GET | `/api/me` | login | Profil sendiri |
| GET | `/api/users` | admin | Daftar pengguna |
| GET | `/internal/users/{id}` | service | Data user (id, name, no_hp, role) |

Seeder: admin `admin@printhub.test` / `password` (hanya development), 2 pelanggan contoh.

### 5.2 catalog-service (port 8002)

**Tabel `products`:** `id`, `nama`, `jenis` (dokumen, fotokopi, banner, stiker, kartu_nama, undangan), `satuan` (enum: lembar, pcs, meter), `deskripsi` (nullable), `aktif` (boolean, default true), timestamps.

**Tabel `price_options`:** `id`, `product_id` (FK, cascade), `ukuran` (string, mis. A4, F4, A3, atau `-`), `warna` (enum: bw, warna, `-`), `harga_per_satuan` (unsigned integer), `bahan` (string, kunci bahan di stock-service), `pemakaian_per_satuan` (decimal 8,2, default 1), timestamps. Unik: (`product_id`, `ukuran`, `warna`).

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/api/products` | login | Produk aktif beserta opsi harga |
| GET | `/api/products/{id}` | login | Detail produk |
| POST, PUT, DELETE | `/api/products`, `/api/products/{id}` | admin | Kelola produk |
| POST, PUT, DELETE | `/api/products/{id}/options`, `/api/options/{id}` | admin | Kelola opsi harga |
| POST | `/api/price/calculate` | login | Hitung harga (lihat bawah) |
| POST | `/internal/price/calculate` | service | Sama dengan di atas |

**Kalkulator harga.** Input: `product_id`, `ukuran`, `warna`, `bolak_balik` (boolean), `jumlah`, `salinan` (default 1).
- Jika satuan `lembar`: `jumlah` = jumlah halaman. `lembar_fisik = bolak_balik ? ceil(jumlah / 2) : jumlah`. `kuantitas = lembar_fisik * salinan`.
- Jika satuan `pcs` atau `meter`: `kuantitas = jumlah * salinan` (abaikan `bolak_balik`).
- `subtotal = kuantitas * harga_per_satuan`. `kebutuhan_bahan = kuantitas * pemakaian_per_satuan`.
- Output: `product_id`, `nama_produk`, `ukuran`, `warna`, `satuan`, `harga_per_satuan`, `kuantitas`, `subtotal`, `bahan`, `kebutuhan_bahan`.
- Error 422 jika kombinasi (`product_id`, `ukuran`, `warna`) tidak ada atau produk tidak aktif.

Seeder (ganti harga dengan harga usahamu): Cetak Dokumen (A4 bw 500, A4 warna 1500, F4 bw 600, A3 bw 1500, A3 warna 4000), Fotokopi (A4 bw 300, F4 bw 350), Banner (meter, 25000), Stiker (A3, 8000), Kartu Nama (pcs, 350), Undangan (pcs, 2500). Bahan: `kertas_a4`, `kertas_f4`, `kertas_a3`, `vinyl_banner`, `kertas_stiker`, `kertas_kartu`, `kertas_undangan`.

### 5.3 order-service (port 8003)

**Tabel `orders`:** `id`, `kode` (unik, format `PRT-YYYYMMDD-NNNN`), `user_id`, `nama_pelanggan` (snapshot), `total` (unsigned integer), `status` (enum: diterima, dicetak, selesai, diambil, dibatalkan; default diterima), `estimasi_selesai` (datetime, nullable), `catatan` (nullable), timestamps.

**Tabel `order_items`:** `id`, `order_id` (FK, cascade), `product_id`, `nama_produk` (snapshot), `spesifikasi` (JSON: ukuran, warna, bolak_balik, jumlah, salinan), `kuantitas`, `harga_per_satuan`, `subtotal`, `bahan`, `kebutuhan_bahan` (decimal 10,2).

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/orders` | pelanggan | Buat pesanan |
| GET | `/api/orders` | login | Pelanggan: miliknya. Admin: semua, filter `status`, `tanggal` |
| GET | `/api/orders/{id}` | pemilik/admin | Detail pesanan beserta item |
| PATCH | `/api/orders/{id}/status` | admin | Ubah status (+ `estimasi_selesai`) |
| PATCH | `/api/orders/{id}/batal` | pemilik/admin | Batalkan (hanya saat `diterima`) |
| GET | `/internal/orders/{id}` | service | `id`, `kode`, `user_id`, `total`, `status` |

**Membuat pesanan.** Body: `items` (array, min 1) berisi `product_id`, `ukuran`, `warna`, `bolak_balik`, `jumlah`, `salinan`; plus `catatan`. Untuk tiap item, panggil `POST {CATALOG_URL}/internal/price/calculate`, salin hasilnya ke `order_items`, jumlahkan `total`. Ambil `nama_pelanggan` dari JWT. Jika catalog-service gagal, kembalikan 503 dan **jangan** simpan pesanan.

**Transisi status:** `diterima -> dicetak -> selesai -> diambil`, dan `diterima -> dibatalkan`. Transisi lain ditolak 422.
- `diterima -> dicetak`: panggil `POST {STOCK_URL}/internal/stock/consume` (lihat 5.6). Jika stok kurang (422) atau stock-service mati, status **tidak berubah** dan pesan dari stock-service diteruskan.
- `selesai -> diambil`: panggil `GET {PAYMENT_URL}/internal/orders/{id}/payment-status`. Hanya boleh jika hasilnya `lunas`, selain itu 422 "Pembayaran belum lunas".

### 5.4 file-service (port 8004)

**Tabel `order_files`:** `id`, `order_id`, `user_id`, `nama_asli`, `file_path`, `mime`, `ukuran` (bytes), `jumlah_halaman` (nullable), timestamps.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/orders/{order_id}/files` | pemilik pesanan | Unggah file (multipart, maks 5 file per pesanan) |
| GET | `/api/orders/{order_id}/files` | pemilik/admin | Daftar file |
| GET | `/api/files/{id}/download` | pemilik/admin | Unduh file |
| DELETE | `/api/files/{id}` | pemilik, hanya jika status pesanan `diterima` | Hapus file |

Sebelum menyimpan, panggil `GET {ORDER_URL}/internal/orders/{order_id}` untuk memastikan pesanan ada dan `user_id`-nya sama dengan `sub` di JWT. Jumlah halaman PDF dibaca otomatis (paket `smalot/pdfparser`); untuk tipe lain isi `null`.
Validasi: PDF, DOC, DOCX, JPG, PNG; maks 20 MB per file. Nama file disimpan acak (UUID), disk privat (tidak bisa diakses lewat URL publik, hanya lewat endpoint download).

### 5.5 payment-service (port 8005)

**Tabel `payments`:** `id`, `order_id`, `user_id`, `jumlah` (unsigned integer), `metode` (enum: transfer, tunai), `bukti` (nullable, path), `status` (enum: menunggu, diterima, ditolak; default menunggu), `catatan_admin` (nullable), `diverifikasi_oleh` (user id, nullable), timestamps.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/orders/{order_id}/payments` | pemilik pesanan | Unggah bukti transfer (jumlah harus sama dengan total pesanan) |
| POST | `/api/orders/{order_id}/payments/tunai` | admin | Catat pembayaran tunai (langsung `diterima`) |
| PATCH | `/api/payments/{id}` | admin | Terima atau tolak (tolak wajib isi `catatan_admin`) |
| GET | `/api/orders/{order_id}/payments` | pemilik/admin | Riwayat pembayaran |
| GET | `/api/payments` | admin | Daftar dengan filter `status` |
| GET | `/api/reports/income` | admin | Total pembayaran `diterima` dalam rentang `from` dan `to` |
| GET | `/internal/orders/{order_id}/payment-status` | service | `belum_bayar`, `menunggu_verifikasi`, atau `lunas` |

**Status pembayaran turunan:** `lunas` bila ada payment `diterima` dengan jumlah sama dengan total; `menunggu_verifikasi` bila ada payment `menunggu`; selain itu `belum_bayar`. Total dan pemilik pesanan diambil dari `GET {ORDER_URL}/internal/orders/{order_id}`. Pesanan `dibatalkan` tidak boleh dibayar. Pesanan yang sudah `lunas` tidak menerima pembayaran baru.
Bukti: JPG, PNG, atau PDF, maks 2 MB, nama acak, disk privat.

### 5.6 stock-service (port 8006)

**Tabel `stocks`:** `id`, `bahan` (unik, kunci seperti `kertas_a4`), `nama`, `satuan` (lembar, meter, pcs), `jumlah` (decimal 12,2), `batas_minimum` (decimal 12,2), timestamps.

**Tabel `stock_movements`:** `id`, `stock_id` (FK), `tipe` (enum: masuk, keluar), `jumlah` (decimal 12,2), `order_id` (nullable), `keterangan` (nullable), timestamps.

| Method | Endpoint | Akses | Fungsi |
|---|---|---|---|
| GET | `/api/stocks` | admin | Daftar stok |
| POST, PUT, DELETE | `/api/stocks`, `/api/stocks/{id}` | admin | Kelola bahan |
| POST | `/api/stocks/{id}/masuk` | admin | Tambah stok (restock) |
| GET | `/api/stocks/menipis` | admin | Stok di bawah `batas_minimum` |
| GET | `/api/stocks/{id}/movements` | admin | Riwayat keluar masuk |
| POST | `/internal/stock/consume` | service | Kurangi stok untuk satu pesanan |

**Consume.** Body: `order_id`, `items` (array `bahan`, `jumlah`). Dalam **satu transaksi database**: cek semua bahan cukup, jika ada yang kurang kembalikan 422 dengan pesan bahan apa yang kurang (tidak mengurangi apa pun), jika cukup kurangi stok dan catat `stock_movements` tipe `keluar` dengan `order_id`. Jika `order_id` sama dipanggil dua kali, abaikan panggilan kedua (idempoten, jangan mengurangi dua kali).
Seeder stok awal: `kertas_a4` 5000, `kertas_f4` 3000, `kertas_a3` 1000, `vinyl_banner` 50 (meter), `kertas_stiker` 200, `kertas_kartu` 500, `kertas_undangan` 500; batas minimum sekitar 10% dari jumlah awal.

## 6. web-frontend (port 8000)

Tidak memiliki tabel bisnis. Menyimpan JWT di session, dan memanggil layanan lain dari controller (server-side), bukan dari JavaScript browser. Helper `ApiClient` meneruskan token di header `Authorization`. Jika layanan mengembalikan 401, arahkan ke halaman login. Jika 503, tampilkan pesan ramah ("Layanan sedang tidak tersedia").

**Pelanggan:** login/daftar, katalog dan harga, form pesanan (pilih produk, ukuran, warna, bolak-balik, jumlah, salinan; **harga tampil langsung** lewat panggilan ke `/api/price/calculate`), unggah file, daftar "Pesanan Saya", detail pesanan (status, file, status pembayaran, tombol unggah bukti).

**Admin:** dashboard (pesanan hari ini, pendapatan bulan ini dari `/api/reports/income`, pembayaran menunggu verifikasi, stok menipis), kelola pesanan (ubah status), verifikasi pembayaran, kelola katalog, kelola stok.

Tampilan: latar putih, kartu `rounded-2xl`, font Poppins, warna utama biru tua (`#1E3A8A`), mobile-first (375 px). Badge status: diterima (abu), dicetak (biru), selesai (hijau), diambil (hijau tua), dibatalkan (merah); pembayaran: belum_bayar (kuning), menunggu_verifikasi (biru), lunas (hijau). Format rupiah `Rp25.000`.

## 7. Alur Utama (end-to-end)

1. Pelanggan login (frontend -> auth-service), membuka katalog (catalog-service).
2. Pelanggan mengisi form pesanan; harga dihitung catalog-service.
3. Frontend memanggil `POST /api/orders`; order-service memanggil catalog-service dan menyimpan pesanan `diterima`.
4. Pelanggan mengunggah file ke file-service (yang memverifikasi pesanan ke order-service).
5. Pelanggan mengunggah bukti bayar ke payment-service (yang membaca total dari order-service); admin menerima, pembayaran menjadi `lunas`.
6. Admin mengubah status `dicetak`: order-service memanggil stock-service untuk mengurangi stok.
7. Admin mengubah status `selesai`, lalu `diambil` (diizinkan hanya jika payment-service menyatakan `lunas`).

## 8. Validasi dan Keamanan

- Password di-hash. Rate limit pada `/api/login`.
- Pelanggan hanya bisa mengakses pesanan, file, dan pembayaran **miliknya**.
- File privat, hanya bisa diunduh lewat endpoint yang mengecek kepemilikan.
- `JWT_SECRET`, `INTERNAL_KEY`, dan `.env` tidak boleh ke GitHub. Sediakan `.env.example` di tiap layanan.
- Semua validasi pakai Form Request, pesan error Bahasa Indonesia.

## 9. Struktur Repositori (monorepo, satu link GitHub public)

```
printhub/
  auth-service/       catalog-service/    order-service/
  file-service/       payment-service/    stock-service/
  web-frontend/
  docs/               (ERD, diagram arsitektur, koleksi Postman)
  start-all.bat
  README.md
  SPEC.md
```
Tiap layanan memiliki `.gitignore` bawaan Laravel (mengabaikan `vendor`, `.env`, `node_modules`).

## 10. Tahap Pengerjaan (satu tahap per prompt, jangan lanjut sebelum lolos uji)

Setiap tahap: kerjakan, uji dengan Postman atau browser, commit, push, centang task board.

**Tahap 1 - Fondasi dan auth-service**
Setup monorepo, `auth-service` (users, register, login, JWT, me), middleware `JwtAuth` dan `RoleMiddleware`, `start-all.bat`.
*Selesai bila:* register dan login mengembalikan token; `GET /api/me` dengan token berhasil, tanpa token 401; `/api/users` ditolak (403) untuk pelanggan.

**Tahap 2 - catalog-service**
Produk, opsi harga, kalkulator harga, seeder.
*Selesai bila:* `POST /api/price/calculate` memberi hasil benar (contoh: A4 bw, 5 halaman, bolak-balik, 2 salinan = 6 lembar x 500 = Rp3.000); kombinasi tidak valid 422.

**Tahap 3 - order-service**
Pesanan dan item, snapshot harga, transisi status (tanpa integrasi stok dan pembayaran dulu).
*Selesai bila:* pesanan dibuat dengan harga dari catalog-service; pelanggan tidak bisa melihat pesanan orang lain; transisi terlarang 422; catalog-service dimatikan -> 503 dan tidak ada pesanan tersimpan.

**Tahap 4 - web-frontend (alur dasar)**
Login, daftar, katalog, form pesanan dengan harga langsung, "Pesanan Saya", detail pesanan.
*Selesai bila:* pelanggan bisa membuat pesanan dari browser dan melihat statusnya.

**Tahap 5 - file-service**
Unggah, daftar, unduh, hapus; integrasi ke frontend.
*Selesai bila:* unggah file ke pesanan sendiri berhasil; ke pesanan orang lain 403; file tidak bisa diakses lewat URL langsung.

**Tahap 6 - payment-service**
Unggah bukti, verifikasi admin, tunai, status pembayaran, laporan pendapatan, integrasi frontend; pasang aturan `diambil` hanya jika lunas di order-service.
*Selesai bila:* alur `belum_bayar -> menunggu_verifikasi -> lunas` dan penolakan berfungsi; pesanan belum lunas tidak bisa `diambil`.

**Tahap 7 - stock-service**
Stok, restock, riwayat, consume atomik dan idempoten; hubungkan ke transisi `dicetak`.
*Selesai bila:* mengubah status ke `dicetak` mengurangi stok; stok kurang -> status tidak berubah dan ada pesan jelas; panggilan consume ganda tidak mengurangi dua kali.

**Tahap 8 - Dashboard admin dan penyempurnaan frontend**
Dashboard, kelola katalog dan stok dari frontend, empty state, flash message, responsif.
*Selesai bila:* admin dapat menjalankan seluruh operasional dari browser.

**Tahap 9 - Pengujian dan dokumentasi**
Feature test alur utama di tiap layanan, uji skenario layanan mati, README (cara instalasi dan menjalankan), diagram arsitektur dan ERD per layanan di `docs/`, koleksi Postman.
*Selesai bila:* semua layanan bisa dijalankan dari nol mengikuti README, dan `php artisan test` hijau di setiap layanan.

## 11. Setup Manual (kerjakan sendiri, hemat token agent)

Dari folder `printhub/`:
```bash
composer create-project laravel/laravel auth-service
composer create-project laravel/laravel catalog-service
composer create-project laravel/laravel order-service
composer create-project laravel/laravel file-service
composer create-project laravel/laravel payment-service
composer create-project laravel/laravel stock-service
composer create-project laravel/laravel web-frontend
```
Di tiap layanan (kecuali frontend): `php artisan install:api`, lalu `composer require firebase/php-jwt`. Di `file-service` tambah `composer require smalot/pdfparser`. Buat 6 database kosong di HeidiSQL (`print_auth`, `print_catalog`, `print_order`, `print_file`, `print_payment`, `print_stock`) dan isi `.env` masing-masing.

## 12. Contoh Prompt untuk Agent

Awal sesi:
> Baca SPEC.md bagian 1, 2, 3, 4, dan 5.1. Konfirmasi paham, lalu kerjakan **Tahap 1 saja**. Langsung kerjakan, jawaban singkat.

Tahap berikutnya:
> Lanjut ke **Tahap N** di SPEC.md. Baca hanya bagian 2, 4, bagian layanan yang bersangkutan, dan bagian tahap itu. Ikuti skema dan endpoint yang tertulis. Setelah selesai, tunjukkan kriteria "Selesai bila" terpenuhi.

Jika agent menyimpang:
> Itu di luar SPEC.md. Kembalikan ke spesifikasi.

## 13. Di Luar Cakupan

Docker dan orkestrasi, API gateway, message queue (RabbitMQ/Kafka), service discovery, payment gateway online, notifikasi WhatsApp/email, desain grafis online, dan aplikasi mobile.
