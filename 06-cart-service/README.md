# 06 - Cart Service (Pertemuan 10) — Port 8006

## Setup dari Nol
```bash
cd D:/projects
composer create-project laravel/laravel cart-service
cd cart-service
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
| `app/Http/Controllers/CartController.php` | `app/Http/Controllers/` |
| `routes/api.php` | `routes/api.php` |
| `bootstrap-app-middleware-snippet.php` | ke `bootstrap/app.php` |
| `config-services-snippet.php` | ke `config/services.php` |

## Langkah Wajib
```bash
php artisan key:generate
# isi JWT_SECRET sama dgn auth-service
php artisan migrate
php artisan serve --port=8006
```

## Test Cepat (Postman)
Jalankan minimal Auth(8001) + Product(8002) + Cart(8006). Untuk test checkout, jalankan juga Order(8003).
1. `GET /api/cart` Bearer buyer → 200 `{items, count, total}`
2. `POST /api/cart` `{"product_id":1,"quantity":2}` → 201
3. `POST /api/cart` produk sama lagi → qty ter-increment (bukan baris baru)
4. `PATCH /api/cart/{id}` `{"quantity":5}` → 200
5. `DELETE /api/cart/{id}` → item terhapus
6. `POST /api/cart/checkout` `{"shipping_address":"Jl. Merdeka 1"}` → 201 + order dibuat + cart kosong

## Checklist
- [ ] Tabel `cart_items` dengan `unique(user_id, product_id)`
- [ ] Tambah produk sama → qty increment, bukan baris baru
- [ ] Stok kurang → 422
- [ ] Checkout sukses → order dibuat di Order Service, cart otomatis kosong
- [ ] Checkout gagal (Order Service mati) → 503, bukan crash
