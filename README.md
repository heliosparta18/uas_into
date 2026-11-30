# Task Management REST API (Laravel 13 + Sanctum + Pest)

RESTful API untuk manajemen tugas (_Task Management_) yang dibangun dengan **Laravel 13**, **Laravel Sanctum**, **Laravel Policy**, **Form Request Validation**, **Eloquent API Resource**, dan **Pest PHP**.

> Dokumen ringkas praktikum juga tersedia di [report.md](report.md).

---

## Daftar Isi

1. [Gambaran Umum & Arsitektur](#1-gambaran-umum--arsitektur)
2. [Perbedaan dengan Repository Lama](#2-perbedaan-dengan-repository-lama)
3. [Skema Database & Relasi](#3-skema-database--relasi)
4. [Penjelasan Mendalam 6 Komponen Wajib](#4-penjelasan-mendalam-6-komponen-wajib)
5. [Dokumentasi Endpoint API & Contoh Request/Response](#5-dokumentasi-endpoint-api--contoh-requestresponse)
6. [Struktur Pengujian (Integration & Unit Testing)](#6-struktur-pengujian-integration--unit-testing)
7. [Cara Instalasi & Menjalankan Secara Lokal](#7-cara-instalasi--menjalankan-secara-lokal)
8. [Bukti Tampilan UI Web](#8-bukti-tampilan-ui-web)

---

## 1. Gambaran Umum & Arsitektur

Setiap request yang masuk ke API diproses melalui lapisan tanggung jawab yang terpisah (_separation of concerns_) agar kode mudah dipahami, diuji, dan dikembangkan:

```mermaid
flowchart LR
    Client["Client / HTTP Request"] --> Route["routes/api.php"]
    Route --> Auth["Middleware auth:sanctum"]
    Auth -->|401 Unauthenticated| Error401["JSON 401"]
    Auth --> FormReq["Form Request Validation"]
    FormReq -->|422 Invalid Input| Error422["JSON 422"]
    FormReq --> Policy["Gate::authorize (TaskPolicy)"]
    Policy -->|403 Forbidden| Error403["JSON 403"]
    Policy --> Controller["TaskController / AuthController"]
    Controller --> Model["Eloquent Model & Enum"]
    Model --> Resource["TaskResource (JSON)"]
```

**Penjelasan alur:**

1. **Routing ([routes/api.php](routes/api.php))**: Memisahkan endpoint publik (`/api/auth/register`, `/api/auth/login`) dan endpoint terproteksi (`auth:sanctum`).
2. **Authentication**: Memverifikasi Bearer token Sanctum pada header `Authorization`.
3. **Validation (Form Request)**: Memastikan format, tipe data, batas panjang, nilai Enum, dan aturan tanggal valid sebelum menyentuh controller atau database.
4. **Authorization (`TaskPolicy`)**: Memeriksa dua hal sekaligus—apakah token memiliki _ability_ yang sesuai, dan apakah user berhak mengakses data tersebut (pemilik data atau `admin`).
5. **Controller & Domain Logic**: Menjalankan operasi CRUD, memfilter data sesuai peran user, serta menjaga konsistensi status (`completed_at` dan transisi status).
6. **API Resource (`TaskResource`)**: Menyeragamkan format output JSON agar tidak mengekspos kolom internal database secara mentah.

---

## 2. Perbedaan dengan Repository Lama

Proyek ini dirancang ulang dari nol pada domain dan arsitektur yang berbeda dari repository lama (_Blog API_):

| Aspek                   | Repository Lama (`Blog` API)                                                                            | Repository Baru (`Task Management` API)                                                                                                                                       |
| ----------------------- | ------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Domain Data**         | `Blog` (`title`, `content`)                                                                             | `Task` (`title`, `description`, `status`, `priority`, `due_date`, `completed_at`) dengan PHP Enum `TaskStatus` & `TaskPriority`                                               |
| **Autentikasi**         | `AuthController` memakai parameter `mode` dengan `match` tanpa default (berisiko `UnhandledMatchError`) | Prefix `/api/auth` dengan validasi array `abilities`, `register` langsung mengembalikan token, `me`, `logout`, dan `logout-all`                                               |
| **Otorisasi**           | Trait kustom `EnsureOwnerTrait` + helper statis `BlogOwnership`                                         | **Laravel Policy** ([TaskPolicy.php](app/Policies/TaskPolicy.php)) + peran user (`admin` vs `member`) + **Sanctum Token Abilities**                                           |
| **CRUD**                | Method manual `browse/read/edit/add/delete` (sempat tidak mengisi `user_id` saat `add`)                 | RESTful `apiResource('tasks', TaskController::class)` dengan [TaskResource.php](app/Http/Resources/TaskResource.php), pagination, serta filter `status`, `priority`, `search` |
| **Validasi**            | Tidak ada validasi pada `BlogController`                                                                | Dedicated **Form Request** (`RegisterRequest`, `LoginRequest`, `StoreTaskRequest`, `UpdateTaskRequest`) + validasi transisi status                                            |
| **Integration Testing** | 5 skenario _happy path_ pada `BlogCrudTest.php`                                                         | Pengujian lengkap di [AuthTest.php](tests/Feature/Api/AuthTest.php) & [TaskApiTest.php](tests/Feature/Api/TaskApiTest.php) (`200`, `201`, `401`, `403`, `404`, `422`)         |
| **Unit Testing**        | 1 test sederhana pada `BlogOwnershipTest.php`                                                           | Pengujian terisolasi pada [TaskPolicyTest.php](tests/Unit/TaskPolicyTest.php) dan [TaskDomainTest.php](tests/Unit/TaskDomainTest.php) menggunakan dataset Pest                |

---

## 3. Skema Database & Relasi

Proyek ini menggunakan 3 tabel inti:

1. **`users`**
    - Kolom: `id`, `name`, `email` (unique), `password` (hashed), `role` (`admin` atau `member`, default `member`), `timestamps`.
    - Relasi: `User hasMany Task`.
2. **`personal_access_tokens`** (Laravel Sanctum)
    - Menyimpan token ter-hash milik user beserta daftar `abilities` dalam format JSON (contoh: `["tasks:read", "tasks:create"]`).
3. **`tasks`**
    - Kolom: `id`, `user_id` (foreign key ke `users.id` dengan `cascadeOnDelete`), `title` (max 150), `description` (nullable), `status` (`todo`, `in_progress`, `done`), `priority` (`low`, `medium`, `high`), `due_date` (nullable date), `completed_at` (nullable timestamp), `timestamps`.
    - Index komposit pada `['user_id', 'status']` untuk mempercepat query daftar task per user.
    - Relasi: `Task belongsTo User`.

---

## 4. Penjelasan Mendalam 6 Komponen Wajib

### 1. Authentikasi

Diimplementasikan pada [AuthController.php](app/Http/Controllers/Api/AuthController.php) menggunakan **Laravel Sanctum** (`HasApiTokens` pada [User.php](app/Models/User.php)):

- **Register (`POST /api/auth/register`)**: Memvalidasi input melalui `RegisterRequest`, menyimpan password dengan `Hash::make()`, menetapkan role `member` secara eksplisit (mencegah _mass-assignment privilege escalation_), lalu langsung menerbitkan Bearer token.
- **Login (`POST /api/auth/login`)**: Memeriksa kecocokan `email` dan `password` dengan `Hash::check()`. User dapat meminta token dengan hak akses terbatas (_scoped abilities_), misalnya hanya `["tasks:read"]` untuk klien _read-only_.
- **Profile (`GET /api/auth/me`)**: Mengembalikan identitas user dan daftar `abilities` milik token yang sedang dipakai.
- **Logout (`POST /api/auth/logout` & `/api/auth/logout-all`)**: Mendukung pencabutan token perangkat saat ini saja (`currentAccessToken()->delete()`) maupun seluruh token aktif di semua perangkat (`tokens()->delete()`).

### 2. Otorisasi

Otorisasi diterapkan secara berlapis di [TaskPolicy.php](app/Policies/TaskPolicy.php) dan dipanggil melalui `Gate::authorize(...)` di [TaskController.php](app/Http/Controllers/Api/TaskController.php):

- **Lapisan 1 — Sanctum Token Abilities:** Method `tokenHasAbility()` memeriksa apakah token yang digunakan memiliki izin `tasks:read`, `tasks:create`, `tasks:update`, atau `tasks:delete`. Jika tidak, Laravel mengembalikan `403 Forbidden` meskipun user tersebut adalah pemilik task.
- **Lapisan 2 — Role & Ownership:**
    - Role **`member`**: Hanya boleh melihat, mengubah, dan menghapus task dengan `$task->user_id === $user->id`.
    - Role **`admin`** (`$user->isAdmin()`): Memiliki akses penuh untuk memantau, memperbarui, atau menghapus task milik user mana pun.
- **Lapisan 3 — Query Scoping:** Pada endpoint `GET /api/tasks`, scope `Task::visibleTo($request->user())` membatasi query database sehingga `member` tidak pernah menerima data milik user lain.

### 3. CRUD (Create, Read, Update, Delete)

Dikelola oleh [TaskController.php](app/Http/Controllers/Api/TaskController.php) melalui `Route::apiResource('tasks', TaskController::class)` dan diformat oleh [TaskResource.php](app/Http/Resources/TaskResource.php):

- **Create (`store`)**: Mengisi `user_id` otomatis dari `$request->user()->id`. Jika task dibuat langsung dengan status `done`, kolom `completed_at` otomatis diisi timestamp saat ini.
- **Read (`index` & `show`)**:
    - `index` menggunakan _eager loading_ `with('user:id,name,email')` untuk mencegah masalah N+1 query, mendukung pagination (`per_page` dibatasi antara 1–50), serta filter `?status=`, `?priority=`, dan `?search=` (mencari di `title` maupun `description`).
    - `show` mengembalikan detail satu task beserta data `owner` dan status `is_overdue`.
- **Update (`update`)**: Memperbarui field yang dikirim (`sometimes`) dan menyinkronkan `completed_at` secara otomatis ketika status berubah menjadi `done` atau berpindah dari `done` ke `in_progress`.
- **Delete (`destroy`)**: Menghapus record task setelah lolos otorisasi `TaskPolicy::delete()`.

### 4. Validation

Seluruh validasi dipisahkan ke kelas **Form Request** dan **PHP Enum**:

- [RegisterRequest.php](app/Http/Requests/Api/RegisterRequest.php): `name` (2–100 karakter), `email` (format email valid & unik di tabel `users`), `password` (minimal 8 karakter & wajib konfirmasi `password_confirmation`).
- [LoginRequest.php](app/Http/Requests/Api/LoginRequest.php): `email`, `password`, serta validasi `abilities.*` menggunakan `Rule::in(['tasks:read', 'tasks:create', 'tasks:update', 'tasks:delete'])`.
- [StoreTaskRequest.php](app/Http/Requests/Api/StoreTaskRequest.php): `title` (wajib, 3–150 karakter), `description` (opsional, maks 5000 karakter), `status` (`Rule::enum(TaskStatus::class)`), `priority` (`Rule::enum(TaskPriority::class)`), dan `due_date` (`after_or_equal:today` agar task baru tidak dibuat dengan tenggat masa lalu).
- [UpdateTaskRequest.php](app/Http/Requests/Api/UpdateTaskRequest.php) + **Business Rule Validation**: Selain validasi tipe dan enum, `TaskController::update()` memvalidasi transisi status via `TaskStatus::canTransitionTo()`. Task yang sudah `done` tidak dapat langsung dikembalikan ke `todo` (harus ke `in_progress` terlebih dahulu) dan akan mengembalikan `422 Unprocessable Content`.

### 5. Integration Testing

Berada di `tests/Feature/Api/` menggunakan **Pest PHP** dan `LazilyRefreshDatabase` pada SQLite `:memory:` untuk menguji alur HTTP end-to-end:

- [AuthTest.php](tests/Feature/Api/AuthTest.php): Menguji registrasi sukses (`201`), validasi registrasi gagal (`422`), login dengan scoped abilities (`200`), penolakan kredensial/ability salah (`422`), akses `/api/auth/me` (`200` dan `401`), serta `logout` & `logout-all`.
- [TaskApiTest.php](tests/Feature/Api/TaskApiTest.php): Menguji penolakan tanpa token (`401`), pembuatan task & validasi ketat (`201` dan `422`), isolasi data antar member, filter `status`/`priority`/`search`, hak akses `admin` lintas user, penolakan akses non-pemilik (`403`), penegakan Sanctum token abilities (`403`), penolakan transisi status terlarang (`422`), dan resource tidak ditemukan (`404`).

### 6. Unit Testing

Berada di `tests/Unit/` untuk menguji aturan domain dan policy secara terisolasi tanpa melalui HTTP layer:

- [TaskPolicyTest.php](tests/Unit/TaskPolicyTest.php): Menguji seluruh method `TaskPolicy` (`viewAny`, `create`, `view`, `update`, `delete`) untuk pemilik, pengguna lain, dan `admin`.
- [TaskDomainTest.php](tests/Unit/TaskDomainTest.php): Menggunakan Pest dataset untuk menguji `Task::isOverdue()` (6 skenario tanggal & status), `TaskStatus::canTransitionTo()` (6 kombinasi transisi status), dan `TaskPriority::weight()` (urutan bobot `low < medium < high`).

---

## 5. Dokumentasi Endpoint API & Contoh Request/Response

### Header Standar

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>   # Wajib untuk endpoint terproteksi
```

### Contoh 1: Register (`POST /api/auth/register`)

**Request:**

```json
{
    "name": "Raka Pratama",
    "email": "raka@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

**Response `201 Created`:**

```json
{
    "message": "Registrasi berhasil.",
    "user": {
        "id": 1,
        "name": "Raka Pratama",
        "email": "raka@example.com",
        "role": "member"
    },
    "token_type": "Bearer",
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "abilities": ["tasks:read", "tasks:create", "tasks:update", "tasks:delete"]
}
```

### Contoh 2: Membuat Task (`POST /api/tasks`)

**Request:**

```json
{
    "title": "Menyusun Dokumentasi API",
    "description": "Menambahkan contoh payload dan alur otorisasi.",
    "status": "in_progress",
    "priority": "high",
    "due_date": "2026-12-04"
}
```

**Response `201 Created`:**

```json
{
    "data": {
        "id": 1,
        "title": "Menyusun Dokumentasi API",
        "description": "Menambahkan contoh payload dan alur otorisasi.",
        "status": "in_progress",
        "priority": "high",
        "due_date": "2026-12-04",
        "is_overdue": false,
        "completed_at": null,
        "created_at": "2026-11-30T13:40:00+00:00",
        "updated_at": "2026-11-30T13:40:00+00:00",
        "owner": {
            "id": 1,
            "name": "Raka Pratama",
            "email": "raka@example.com"
        }
    },
    "message": "Task berhasil dibuat."
}
```

### Contoh 3: Ringkasan Seluruh Endpoint

| Group | Method      | Endpoint               | Ability        | Deskripsi                                             |
| ----- | ----------- | ---------------------- | -------------- | ----------------------------------------------------- |
| Auth  | `POST`      | `/api/auth/register`   | -              | Registrasi user baru (`member`)                       |
| Auth  | `POST`      | `/api/auth/login`      | -              | Login & buat token (opsional `abilities`)             |
| Auth  | `GET`       | `/api/auth/me`         | -              | Profil user & abilities token aktif                   |
| Auth  | `POST`      | `/api/auth/logout`     | -              | Hapus token saat ini                                  |
| Auth  | `POST`      | `/api/auth/logout-all` | -              | Hapus semua token milik user                          |
| Tasks | `GET`       | `/api/tasks`           | `tasks:read`   | Daftar task + filter (`status`, `priority`, `search`) |
| Tasks | `POST`      | `/api/tasks`           | `tasks:create` | Tambah task baru                                      |
| Tasks | `GET`       | `/api/tasks/{task}`    | `tasks:read`   | Detail task                                           |
| Tasks | `PUT/PATCH` | `/api/tasks/{task}`    | `tasks:update` | Update task & sinkronisasi `completed_at`             |
| Tasks | `DELETE`    | `/api/tasks/{task}`    | `tasks:delete` | Hapus task                                            |

---

## 6. Struktur Pengujian (Integration & Unit Testing)

Hasil eksekusi pengujian terakhir dengan `php artisan test --compact`:

- **Total Test:** `33 passed` (`0 failed`)
- **Total Assertions:** `99`
- **Formatter (`vendor/bin/pint --format agent`):** `passed`

```bash
# Menjalankan seluruh test suite
php artisan test --compact

# Menjalankan hanya Integration Test
php artisan test tests/Feature/Api --compact

# Menjalankan hanya Unit Test
php artisan test tests/Unit --compact
```

---

## 7. Cara Instalasi & Menjalankan Secara Lokal

```bash
# 1. Clone repository
git clone https://github.com/heliosparta18/uas_into.git
cd uas_into

# 2. Install dependensi PHP
composer install

# 3. Konfigurasi environment & database
cp .env.example .env
php artisan key:generate
php artisan migrate

# 4. Jalankan server pengembangan
php artisan serve
```

---

## 8. Bukti Tampilan UI Web

Halaman utama (`GET /`) menyediakan antarmuka **Liquid Glass** untuk memastikan layanan web, koneksi database, dan endpoint API berjalan dengan baik:

### A. Tampilan UI Awal (Full View)
Menampilkan latar belakang landscape 3D parallax, panel status **UAS Interoperabilitas** di sisi kanan, dan pemutar musik Liquid Glass dengan lirik tersinkronisasi di kiri bawah.

![Tampilan UI Awal](docs/screenshots/ui-overview.jpg)

### B. Panel Utama Status Layanan (Kotak Kanan)
Menampilkan status aktif web & database, 4-in-1 *segmented control* (`Environment`, `Database`, `Laravel`, `PHP`) dengan slider Liquid Glass berjejak cair, tombol **Uji Koneksi Health Check** beranimasi tetesan air 3D, serta daftar endpoint utama API.

![Panel Status UAS Interoperabilitas](docs/screenshots/ui-status-card.jpg)

### C. Pemutar Musik & Daftar Lagu (Kotak Kiri Bawah)
Menampilkan lirik tersinkronisasi yang bergeser mulus ke atas, *progress bar* dengan hitungan detik, serta daftar lagu (*Merry Christmas, Please Don't Call*, *Bye x Into You (Altare)*, *Magnolia*, dan *Cinderella ft. Ty Dolla $ign*) yang terbuka dengan animasi *sliding* dan membesar.

![Pemutar Musik Liquid Glass](docs/screenshots/ui-music-player.jpg)
