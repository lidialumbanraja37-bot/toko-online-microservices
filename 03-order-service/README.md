# 03 - Order Service (Pertemuan 6) — Port 8003

## Setup dari Nol

```bash
cd D:/projects
composer create-project laravel/laravel order-service
cd order-service
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

## Copy File dari Folder Ini

| File di folder ini | Salin ke |
|---|---|
| `.env.example` | `.env` |
| `database/migrations/*.php` | `database/migrations/` |
| `app/Models/*.php` | `app/Models/` |
| `app/Http/Middleware/VerifyToken.php` | `app/Http/Middleware/` |
| `app/Http/Controllers/OrderController.php` | `app/Http/Controllers/` |
| `app/Jobs/SendOrderNotification.php` | `app/Jobs/` |
| `routes/api.php` | `routes/api.php` |
| `bootstrap-app-middleware-snippet.php` | tambahkan ke `bootstrap/app.php` |
| `config-services-snippet.php` | tambahkan ke `config/services.php` |

## Langkah Wajib

```bash
php artisan key:generate
# Isi JWT_SECRET (sama dgn auth-service) di .env
php artisan migrate
# Queue pakai driver database supaya SendOrderNotification jalan di background
php artisan queue:table
php artisan migrate
php artisan serve --port=8003
# di terminal terpisah, jalankan worker queue:
php artisan queue:work
```

Di `.env`, pastikan `QUEUE_CONNECTION=database` (default Laravel 11 biasanya `database` atau `sync`; ubah ke `database` supaya job benar-benar diproses di background sesuai semangat P9).

## Test Cepat (Postman)
Jalankan Auth (8001) + Product (8002) + Order (8003). Pastikan ada produk stok > 0.
1. `POST /api/orders` Bearer buyer → 201 + `order_number`
2. Cek `products.stock` berkurang di phpMyAdmin
3. `GET /api/orders` Bearer buyer → hanya order miliknya
4. `GET /api/orders/seller/list` Bearer seller → order yang memuat produknya
5. `PUT /api/orders/{id}/status` Bearer seller → status berubah

## Checklist
- [ ] Tabel `orders`, `order_items` (dan `jobs` dari queue:table) ada di `toko_online`
- [ ] Checkout sukses, stok berkurang, `order_items` menyimpan snapshot nama & harga
- [ ] Checkout stok kurang → 422
- [ ] `queue:work` jalan, job `SendOrderNotification` terkirim (cek tabel `notifications` di service 05)
