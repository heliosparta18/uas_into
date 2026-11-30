# Task Management REST API (Laravel 13 + Sanctum)

RESTful API untuk manajemen tugas (*task management*) yang dibangun dengan **Laravel 13**, **Laravel Sanctum**, **Laravel Policy**, **Form Request Validation**, dan **Pest PHP**.

Lihat dokumentasi lengkap dan pembahasan praktikum pada [LAPORAN_PRAKTIKUM.md](LAPORAN_PRAKTIKUM.md).

## Fitur Utama

1. **Authentikasi** — Registrasi, login dengan *scoped token abilities*, cek profil (`/api/auth/me`), logout, dan pencabutan seluruh token (`/api/auth/logout-all`) menggunakan Laravel Sanctum.
2. **Otorisasi** — `TaskPolicy` dengan kontrol kepemilikan (*ownership*), peran (`admin` vs `member`), dan pemeriksaan kemampuan token (`tasks:read`, `tasks:create`, `tasks:update`, `tasks:delete`).
3. **CRUD** — Resource `/api/tasks` lengkap dengan `TaskResource`, pagination, filter `status`/`priority`, serta pencarian `search`.
4. **Validation** — Dedicated Form Request (`RegisterRequest`, `LoginRequest`, `StoreTaskRequest`, `UpdateTaskRequest`), validasi PHP Enum (`TaskStatus`, `TaskPriority`), dan validasi transisi status.
5. **Integration Testing** — Pengujian endpoint Auth dan Task CRUD di `tests/Feature/Api/`.
6. **Unit Testing** — Pengujian terisolasi untuk `TaskPolicy` dan logika domain `Task` di `tests/Unit/`.

## Menjalankan Secara Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## Menjalankan Pengujian

```bash
php artisan test --compact
```
