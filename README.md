# Toko Online — Microservice Architecture (Laravel)

Sistem e-commerce sederhana yang dipecah menjadi **6 microservice Laravel independen**,
semuanya terhubung ke satu database MySQL yang sama (`toko_online`) dan saling
memverifikasi JWT secara lokal memakai `JWT_SECRET` yang sama.

## Struktur Service

| # | Service | Folder | Port | Tabel yang dibuat |
|---|---|---|---|---|
| 1 | Auth Service | [`01-auth-service`](./01-auth-service) | 8001 | `users` |
| 2 | Product Service | [`02-product-service`](./02-product-service) | 8002 | `categories`, `products`, `category_product` |
| 3 | Order Service | [`03-order-service`](./03-order-service) | 8003 | `orders`, `order_items` |
| 4 | Payment Service | [`04-payment-service`](./04-payment-service) | 8004 | `payments` |
| 5 | Notification Service | [`05-notification-service`](./05-notification-service) | 8005 | `notifications` |
| 6 | Cart Service | [`06-cart-service`](./06-cart-service) | 8006 | `cart_items` |

## Catatan Penting

Folder tiap service di repo ini **belum berupa project Laravel yang lengkap** —
isinya hanya file-file inti (Model, Controller, Migration, Route, config) yang
perlu ditempelkan ke instalasi Laravel baru (`laravel new`). Ini disengaja supaya
repo ringan dan tidak menyertakan `vendor/` atau file boilerplate Laravel.

Ikuti urutan setup dan panduan lengkap di [`SETUP_GUIDE.md`](./SETUP_GUIDE.md),
lalu detail langkah tiap service ada di `README.md` masing-masing folder.

## Quick Start

```bash
git clone https://github.com/<username>/<nama-repo>.git
cd <nama-repo>
```

Lalu ikuti langkah 1–6 di `SETUP_GUIDE.md` untuk setup tiap service secara berurutan
(Auth → Product → Order → Payment → Notification → Cart).
