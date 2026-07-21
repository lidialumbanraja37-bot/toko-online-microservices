# 05 - Notification Service (Pertemuan 9) — Port 8005

> **Catatan:** modul resmi Pertemuan 9 tidak pernah di-upload ke saya (hanya muncul
> sebagai "Preview P9" di modul Payment Service). Service ini saya bangun dari nol
> mengikuti pola arsitektur yang sama persis dengan P4-P10 (shared DB `toko_online`,
> JWT lokal, dst) dan sesuai preview: tabel `notifications`, endpoint list & read,
> serta dipicu otomatis oleh Order Service & Payment Service lewat Laravel Queue.

## Setup dari Nol
```bash
cd D:/projects
composer create-project laravel/laravel notification-service
cd notification-service
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

## Copy File dari Folder Ini
| File | Salin ke |
|---|---|
| `.env.example` | `.env` |
| `database/migrations/*.php` | `database/migrations/` |
| `app/Models/User.php`, `Notification.php` | `app/Models/` |
| `app/Http/Middleware/VerifyToken.php` | `app/Http/Middleware/` |
| `app/Http/Controllers/NotificationController.php` | `app/Http/Controllers/` |
| `routes/api.php` | `routes/api.php` |
| `bootstrap-app-middleware-snippet.php` | ke `bootstrap/app.php` |

## Langkah Wajib
```bash
php artisan key:generate
# isi JWT_SECRET sama dgn auth-service
php artisan migrate
php artisan serve --port=8005
```

## Cara Kerja Integrasi
1. Buyer checkout di Order Service (8003) → order dibuat → job `SendOrderNotification`
   di-dispatch ke queue Order Service → job mem-POST ke `http://localhost:8005/api/notifications`.
2. Seller verifikasi/tolak pembayaran di Payment Service (8004) → job `SendPaymentNotification`
   mem-POST ke endpoint yang sama.
3. Buyer bisa `GET /api/notifications` (Bearer token) untuk lihat notifikasi miliknya.

**Wajib jalankan `php artisan queue:work` di Order Service DAN Payment Service** supaya
job terkirim (kalau `QUEUE_CONNECTION=sync`, job langsung jalan tanpa perlu worker terpisah —
lebih mudah untuk demo praktikum, tapi kurang "realistis". Silakan pilih salah satu di `.env`
masing-masing service: `QUEUE_CONNECTION=sync` untuk simple, atau `database` + `queue:work` untuk sesuai spek P9).

## Test Cepat (Postman)
1. Lakukan checkout di Order Service → cek tabel `notifications` bertambah baris `type=order_created`
2. `GET http://localhost:8005/api/notifications` Bearer buyer token → 200 + list + `unread_count`
3. `PUT /api/notifications/{id}/read` → `is_read: true`
4. Verifikasi payment di Payment Service → cek notifikasi baru `type=payment_verified`

## Checklist
- [ ] Tabel `notifications` ada di `toko_online`
- [ ] Checkout order → notifikasi otomatis tercatat
- [ ] Verifikasi payment → notifikasi otomatis tercatat
- [ ] `GET /api/notifications` → hanya notifikasi milik user login
- [ ] `PUT /api/notifications/{id}/read` → status berubah dibaca
