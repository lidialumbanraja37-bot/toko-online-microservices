# Panduan Menjalankan Seluruh Sistem — Microservice Architecture (P4–P10)

Sistem ini terdiri dari **6 service Laravel independen**, semuanya connect ke **satu
database MySQL yang sama**: `toko_online`. Semua service memverifikasi JWT **secara lokal**
memakai **JWT_SECRET yang sama persis** — tidak ada HTTP call untuk sekadar verifikasi token.

| # | Service | Folder | Port | Tabel yang dibuat |
|---|---|---|---|---|
| 1 | Auth Service (P4) | `01-auth-service` | 8001 | `users` |
| 2 | Product Service (P5) | `02-product-service` | 8002 | `categories`, `products`, `category_product` |
| 3 | Order Service (P6) | `03-order-service` | 8003 | `orders`, `order_items` |
| — | *(P7 = UTS, evaluasi P4-P6, tidak ada service baru)* | — | — | — |
| 4 | Payment Service (P8) | `04-payment-service` | 8004 | `payments` |
| 5 | Notification Service (P9) | `05-notification-service` | 8005 | `notifications` |
| 6 | Cart Service (P10) | `06-cart-service` | 8006 | `cart_items` |

## 0. Persiapan Sekali di Awal

1. Install XAMPP/Laragon (PHP 8.2+, MySQL, Composer) atau setup manual.
2. Di phpMyAdmin, buat **satu** database: `toko_online`. Jangan buat database lain.
3. Siapkan 6 folder project terpisah, satu per service, di `D:/projects/` (atau lokasi lain).

## 1. Urutan Wajib Setup (jangan dibalik)

Urutan ini penting karena migration service belakangan punya foreign key ke tabel
yang dibuat service sebelumnya (`orders` butuh `users`; `payments` butuh `orders`; dst).

1. **Auth Service** — setup lengkap dulu, migrate, lalu jalankan `php artisan jwt:secret`.
   **Catat nilai `JWT_SECRET` yang muncul** — nilai ini dipakai di 5 service lainnya.
2. **Product Service** — setup, isi `JWT_SECRET` yang sama, migrate.
3. **Order Service** — setup, isi `JWT_SECRET` yang sama, migrate.
4. **Payment Service** — setup, isi `JWT_SECRET` yang sama, migrate.
5. **Notification Service** — setup, isi `JWT_SECRET` yang sama, migrate.
6. **Cart Service** — setup, isi `JWT_SECRET` yang sama, migrate.

Detail langkah tiap service ada di `README.md` masing-masing folder.

## 2. Menjalankan Semua Service Bersamaan

Buka **6 terminal** (atau 1 terminal dengan 6 tab), satu untuk tiap service:

```bash
# Terminal 1
cd D:/projects/auth-service && php artisan serve --port=8001

# Terminal 2
cd D:/projects/product-service && php artisan serve --port=8002

# Terminal 3
cd D:/projects/order-service && php artisan serve --port=8003

# Terminal 4
cd D:/projects/payment-service && php artisan serve --port=8004

# Terminal 5
cd D:/projects/notification-service && php artisan serve --port=8005

# Terminal 6
cd D:/projects/cart-service && php artisan serve --port=8006
```

Opsional (kalau pakai `QUEUE_CONNECTION=database` di Order & Payment Service untuk
notifikasi background sesuai P9): tambah 2 terminal lagi untuk `php artisan queue:work`
di masing-masing folder tersebut. Kalau mau simpel untuk demo, set
`QUEUE_CONNECTION=sync` saja di `.env` Order & Payment Service — job jalan langsung
tanpa worker terpisah.

## 3. Skenario Testing End-to-End (untuk laporan)

Urutan ini membuktikan seluruh sistem terintegrasi:

1. **Register** 3 akun di Auth Service: buyer, seller, admin.
2. **Login** sebagai seller → dapat token.
3. Seller **buat kategori** (kalau admin diperlukan, login admin dulu) dan **buat produk** dengan stok, di Product Service.
4. **Login** sebagai buyer → dapat token.
5. Buyer **tambah produk ke cart** (Cart Service) 2x untuk lihat qty increment.
6. Buyer **checkout dari cart** → Cart Service memanggil Order Service → order
   dan order_items tercipta, stok produk berkurang, cart otomatis kosong.
7. Cek **Notification Service**: notifikasi `order_created` otomatis tercatat untuk buyer.
8. Buyer **upload bukti bayar** di Payment Service untuk order tadi.
9. Seller **verifikasi pembayaran** → status order berubah jadi `processing`.
10. Cek **Notification Service** lagi: notifikasi `payment_verified` otomatis tercatat.
11. Seller **update status order** ke `shipped`, lalu `delivered`.

## 4. Kesalahan Umum & Solusinya

| Gejala | Penyebab | Solusi |
|---|---|---|
| `401 Token tidak valid` di service lain padahal baru login di Auth | `JWT_SECRET` tidak sama persis | Copy ulang nilai `JWT_SECRET` dari `auth-service/.env`, jangan generate ulang dengan `jwt:secret` di service lain |
| `SQLSTATE: Base table or view not found: products` saat migrate Order Service | Product Service belum di-migrate dulu / pakai database beda | Pastikan urutan migrate sesuai §1, dan `DB_DATABASE=toko_online` di SEMUA `.env` |
| Checkout dari Cart Service selalu gagal `503` | Order Service belum jalan di port 8003 | Jalankan Order Service dulu sebelum test checkout |
| Foto produk/bukti bayar 404 saat diakses lewat browser | Lupa `php artisan storage:link` | Jalankan di Product Service dan Payment Service |
| `419` atau CORS error dari Postman | Biasanya tidak terjadi untuk API `routes/api.php` murni | Pastikan request memang ke `/api/...`, bukan ke root domain |
| Notifikasi tidak pernah muncul | Queue worker tidak jalan (kalau pakai `QUEUE_CONNECTION=database`) | Jalankan `php artisan queue:work`, atau set `QUEUE_CONNECTION=sync` untuk testing cepat |

## 5. Struktur Folder Paket Ini

```
microservices/
├── 01-auth-service/          (P4 — port 8001)
├── 02-product-service/       (P5 — port 8002)
├── 03-order-service/         (P6 — port 8003)
├── 04-payment-service/       (P8 — port 8004)
├── 05-notification-service/  (P9 — port 8005, dibangun ulang karena modul aslinya tidak ada)
├── 06-cart-service/          (P10 — port 8006)
└── SETUP_GUIDE.md            (file ini)
```

Setiap folder service berisi struktur siap-copy ke project Laravel baru:
`.env.example`, `database/migrations/`, `app/Models/`, `app/Http/Controllers/`,
`app/Http/Middleware/`, `app/Jobs/` (kalau ada), `routes/api.php`, snippet untuk
`bootstrap/app.php` & `config/services.php`, dan `README.md` masing-masing.
