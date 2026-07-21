# 01 - Auth Service (Pertemuan 4) — Port 8001

## Setup dari Nol

```bash
cd D:/projects
composer create-project laravel/laravel auth-service
cd auth-service
composer require tymon/jwt-auth
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
```

## Copy File dari Folder Ini

| File di folder ini | Salin ke |
|---|---|
| `.env.example` | `.env` (lalu isi `APP_KEY` dengan `php artisan key:generate`) |
| `database/migrations/0001_01_01_000000_create_users_table.php` | timpa file migration users bawaan Laravel (yang namanya `..._create_users_table.php`) |
| `app/Models/User.php` | `app/Models/User.php` |
| `app/Http/Controllers/AuthController.php` | `app/Http/Controllers/AuthController.php` (buat lewat `php artisan make:controller AuthController` dulu baru timpa) |
| `routes/api.php` | `routes/api.php` |
| `config/auth.php` (bagian `defaults` & `guards` & `providers`) | merge ke `config/auth.php` |

## Langkah Wajib

```bash
# 1. Pastikan database toko_online sudah ada di phpMyAdmin/MySQL
# 2. Generate APP_KEY
php artisan key:generate
# 3. Generate JWT_SECRET (HANYA DI SINI, sekali saja untuk seluruh sistem)
php artisan jwt:secret
# CATAT nilai JWT_SECRET yang muncul di .env, akan dipakai di 5 service lainnya
# 4. Migrate
php artisan migrate
# 5. Jalankan
php artisan serve --port=8001
```

## Test Cepat (Postman)

1. `POST http://localhost:8001/api/auth/register` — body: `{"name":"Budi","email":"budi@test.com","password":"123456","role":"buyer"}`
2. `POST http://localhost:8001/api/auth/register` — body: `{"name":"Sari","email":"sari@test.com","password":"123456","role":"seller"}`
3. `POST http://localhost:8001/api/auth/register` — body: `{"name":"Admin","email":"admin@test.com","password":"123456","role":"admin"}`
4. `POST http://localhost:8001/api/auth/login` — body: `{"email":"budi@test.com","password":"123456"}` → simpan token
5. `GET http://localhost:8001/api/auth/me` — header `Authorization: Bearer <token>`

## Checklist
- [ ] Tabel `users` ada kolom `role`
- [ ] Register buyer, seller, admin sukses (201 + token)
- [ ] Login benar → 200 + token; salah → 401
- [ ] `/api/auth/me` dengan token → 200; tanpa token → 401
- [ ] `JWT_SECRET` sudah dicatat untuk disalin ke service lain
