# 02 - Product Service (Pertemuan 5) — Port 8002

> **Perubahan dari modul asli:** modul P5 asli memakai database `product_db` terpisah dan
> memverifikasi token dengan HTTP call ke Auth Service. Di sini **disatukan ke `toko_online`**
> dan verifikasi token dibuat **lokal (JWT)** — supaya konsisten dengan Order/Payment/Cart Service
> yang butuh membaca tabel `products` di database yang sama, dan supaya tidak error kalau
> Auth Service sedang tidak menyala.

## Setup dari Nol

```bash
cd D:/projects
composer create-project laravel/laravel product-service
cd product-service
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

## Copy File dari Folder Ini

| File di folder ini | Salin ke |
|---|---|
| `.env.example` | `.env` |
| `database/migrations/*.php` | `database/migrations/` (3 file baru) |
| `app/Models/User.php`, `Category.php`, `Product.php` | `app/Models/` |
| `app/Http/Middleware/VerifyToken.php` | `app/Http/Middleware/` (buat dulu dgn `php artisan make:middleware VerifyToken`) |
| `app/Http/Controllers/CategoryController.php`, `ProductController.php` | `app/Http/Controllers/` |
| `routes/api.php` | `routes/api.php` |
| `bootstrap-app-middleware-snippet.php` | tambahkan isinya ke `bootstrap/app.php` |

## Langkah Wajib

```bash
php artisan key:generate
# Buka .env, isi JWT_SECRET dengan nilai PERSIS dari auth-service/.env
php artisan migrate
php artisan storage:link
php artisan serve --port=8002
```

## Test Cepat (Postman)
1. `GET http://localhost:8002/api/categories` (tanpa token) → 200
2. `POST /api/categories` Bearer admin token → 201
3. `POST /api/categories` Bearer seller token → 403
4. `POST /api/products` Bearer seller token (form-data: name, price, stock, category_ids[], image) → 201
5. `GET /api/products` → 200 + pagination
6. `GET /api/products/{slug}` → 200 + detail

## Checklist
- [ ] Database `toko_online` punya tabel `categories`, `products`, `category_product`
- [ ] `GET /api/categories` tanpa token → 200
- [ ] `POST /api/categories` admin → 201, seller → 403
- [ ] `POST /api/products` seller → 201, buyer → 403
- [ ] Foto produk bisa diakses lewat `/storage/products/...`
