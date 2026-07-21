# 04 - Payment Service (Pertemuan 8) — Port 8004

## Setup dari Nol
```bash
cd D:/projects
composer create-project laravel/laravel payment-service
cd payment-service
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

## Copy File dari Folder Ini
| File | Salin ke |
|---|---|
| `.env.example` | `.env` |
| `database/migrations/*.php` | `database/migrations/` |
| `app/Models/*.php` | `app/Models/` |
| `app/Http/Middleware/VerifyToken.php` | `app/Http/Middleware/` |
| `app/Http/Controllers/PaymentController.php` | `app/Http/Controllers/` |
| `app/Jobs/SendPaymentNotification.php` | `app/Jobs/` |
| `routes/api.php` | `routes/api.php` |
| `bootstrap-app-middleware-snippet.php` | ke `bootstrap/app.php` |
| `config-services-snippet.php` | ke `config/services.php` |

## Langkah Wajib
```bash
php artisan key:generate
# isi JWT_SECRET sama dgn auth-service
php artisan migrate
php artisan storage:link
php artisan serve --port=8004
php artisan queue:work   # terminal terpisah
```

## Test Cepat (Postman)
Jalankan Auth(8001), Product(8002), Order(8003), Payment(8004). Buat order dulu, catat `order_id`.
1. `POST /api/payments` form-data (order_id, amount, proof_image) Bearer buyer → 201 pending
2. `PUT /api/payments/{id}/verify` Bearer seller → payment verified, order jadi processing
3. `PUT /api/payments/{id}/reject` Bearer seller → payment rejected, order kembali pending

## Checklist
- [ ] Tabel `payments` ada di `toko_online`
- [ ] Upload bukti bayar tersimpan di `storage/app/public/payments`
- [ ] Verify → order.status berubah `processing`
- [ ] Reject → order.status kembali `pending`
