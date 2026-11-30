# Laporan Praktikum API — Task Management REST API

## 1. Ringkasan Proyek

Proyek ini adalah implementasi **RESTful API Manajemen Tugas (Task Management API)** menggunakan **Laravel 13**, **Laravel Sanctum**, dan **Pest PHP**. Proyek ini dirancang sebagai pengembangan yang berbeda secara arsitektural maupun domain dari repository lama (*Blog API*), dengan fokus pada pemisahan tanggung jawab (*separation of concerns*), validasi terstruktur, otorisasi berbasis Policy dan peran (*role-based*), serta cakupan pengujian otomatis (Integration Testing dan Unit Testing).

---

## 2. Perbedaan dengan Repository Lama

| Aspek | Repository Lama (`Blog` API) | Repository Baru (`Task Management` API) |
|---|---|---|
| **Domain Data** | `Blog` (`title`, `content`) | `Task` (`title`, `description`, `status`, `priority`, `due_date`, `completed_at`) dengan PHP Enum `TaskStatus` & `TaskPriority` |
| **Autentikasi** | `AuthController` dengan parameter `mode` yang rentan `UnhandledMatchError` | `AuthController` di bawah prefix `/api/auth` dengan validasi array `abilities`, `register` langsung mengembalikan token, `me`, `logout`, dan `logout-all` |
| **Otorisasi** | Trait kustom `EnsureOwnerTrait` + helper statis `BlogOwnership` | **Laravel Policy** (`TaskPolicy`) dipadukan dengan role (`admin` vs `member`) dan **Sanctum Token Abilities** |
| **CRUD** | Method manual `browse/read/edit/add/delete` tanpa `user_id` saat `add` | RESTful `apiResource('tasks', TaskController::class)` dengan `TaskResource`, pagination, serta filter `status`, `priority`, dan `search` |
| **Validasi** | Tidak ada validasi di `BlogController` | Dedicated **Form Request** (`RegisterRequest`, `LoginRequest`, `StoreTaskRequest`, `UpdateTaskRequest`) + validasi transisi status |
| **Integration Testing** | 5 skenario *happy path* pada `BlogCrudTest.php` | Skenario lengkap di `AuthTest.php` dan `TaskApiTest.php` (401, 403 role/ability, 404, 422, filter, CRUD) |
| **Unit Testing** | 1 test sederhana di `BlogOwnershipTest.php` | Pengujian terisolasi pada `TaskPolicyTest.php` dan `TaskDomainTest.php` (dataset Pest untuk `isOverdue`, transisi status, dan bobot prioritas) |

---

## 3. Daftar Endpoint API

### A. Autentikasi (`/api/auth`)

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| `POST` | `/api/auth/register` | Publik | Mendaftarkan user baru (`role: member`) dan mengembalikan Bearer token |
| `POST` | `/api/auth/login` | Publik | Login dan menerbitkan token Sanctum (mendukung scoped `abilities`) |
| `GET` | `/api/auth/me` | `auth:sanctum` | Mengambil profil user yang sedang login beserta abilities token |
| `POST` | `/api/auth/logout` | `auth:sanctum` | Mencabut token yang sedang digunakan |
| `POST` | `/api/auth/logout-all` | `auth:sanctum` | Mencabut seluruh token milik user |

### B. Manajemen Task (`/api/tasks`)

Semua endpoint di bawah ini dilindungi middleware `auth:sanctum` dan diotorisasi melalui `TaskPolicy`:

| Method | Endpoint | Ability Wajib | Deskripsi |
|---|---|---|---|
| `GET` | `/api/tasks` | `tasks:read` | Menampilkan daftar task (mendukung `?status=`, `?priority=`, `?search=`, `?per_page=`) |
| `POST` | `/api/tasks` | `tasks:create` | Membuat task baru milik user yang terautentikasi |
| `GET` | `/api/tasks/{task}` | `tasks:read` | Menampilkan detail task berdasarkan ID |
| `PUT/PATCH` | `/api/tasks/{task}` | `tasks:update` | Memperbarui data dan status task |
| `DELETE` | `/api/tasks/{task}` | `tasks:delete` | Menghapus task |

---

## 4. Implementasi 6 Komponen Wajib

### 1. Authentikasi
Diimplementasikan pada [AuthController.php](app/Http/Controllers/Api/AuthController.php) menggunakan **Laravel Sanctum** (`HasApiTokens` pada [User.php](app/Models/User.php)):
- `register` membuat user dengan password ter-hash (`Hash::make`), role default `member`, serta menerbitkan token awal.
- `login` memverifikasi kredensial menggunakan `Hash::check` dan menerbitkan `personal_access_tokens` dengan cakupan `abilities` yang diminta (atau seluruh ability standar jika tidak dispesifikasikan).
- `me` mengembalikan profil user beserta abilities token aktif.
- `logout` dan `logoutAll` mencabut token aktif sehingga token tidak dapat digunakan kembali.

### 2. Otorisasi
Otorisasi diterapkan berlapis melalui [TaskPolicy.php](app/Policies/TaskPolicy.php) dan dipanggil di [TaskController.php](app/Http/Controllers/Api/TaskController.php) menggunakan `Gate::authorize(...)`:
- **Role-based:** User dengan role `admin` (`User::isAdmin()`) dapat melihat, mengubah, dan menghapus task milik semua user; user `member` hanya dapat mengakses task miliknya sendiri (`$task->user_id === $user->id`).
- **Token Abilities:** Setiap aksi memeriksa kemampuan token (`tasks:read`, `tasks:create`, `tasks:update`, `tasks:delete`) melalui `tokenCan()`.
- **Query Scoping:** Pada `TaskController::index()`, scope `Task::visibleTo($user)` memastikan `member` hanya menerima daftar task miliknya sendiri.

### 3. CRUD
Diimplementasikan secara RESTful melalui `Route::apiResource('tasks', TaskController::class)` pada [routes/api.php](routes/api.php) dan diformat dengan [TaskResource.php](app/Http/Resources/TaskResource.php):
- **Create (`store`):** Mengisi `user_id` secara otomatis dari user terautentikasi dan mengatur `completed_at` apabila status awal `done`.
- **Read (`index` & `show`):** Mendukung pagination (`per_page` dibatasi 1–50), pencarian (`search`), filter `status` dan `priority`, serta eager loading relasi `user` untuk mencegah N+1 query.
- **Update (`update`):** Memperbarui atribut task dan menyinkronkan `completed_at` saat status berubah ke/dari `done`.
- **Delete (`destroy`):** Menghapus task dan mengembalikan respons JSON konfirmasi.

### 4. Validation
Seluruh input divalidasi menggunakan **Form Request**:
- [RegisterRequest.php](app/Http/Requests/Api/RegisterRequest.php): validasi `name`, keunikan `email`, panjang `password` minimal 8 karakter, dan `confirmed`.
- [LoginRequest.php](app/Http/Requests/Api/LoginRequest.php): validasi `email`, `password`, serta `abilities` menggunakan `Rule::in(LoginRequest::ALLOWED_ABILITIES)`.
- [StoreTaskRequest.php](app/Http/Requests/Api/StoreTaskRequest.php): validasi `title` (`min:3`, `max:150`), `status` (`Rule::enum(TaskStatus::class)`), `priority` (`Rule::enum(TaskPriority::class)`), dan `due_date` (`after_or_equal:today`).
- [UpdateTaskRequest.php](app/Http/Requests/Api/UpdateTaskRequest.php): validasi parsial (`sometimes`) serta validasi aturan bisnis transisi status di `TaskController::update()` (`done` tidak dapat dikembalikan langsung ke `todo`).

### 5. Integration Testing
Integration testing berada di `tests/Feature/Api/` menggunakan **Pest PHP** dan trait `LazilyRefreshDatabase` dengan database SQLite `:memory:`:
- [AuthTest.php](tests/Feature/Api/AuthTest.php): menguji registrasi berhasil & gagal (422), login dengan scoped abilities, penolakan kredensial/ability tidak valid, endpoint `/api/auth/me` (200 & 401), serta pencabutan token pada `logout` dan `logout-all`.
- [TaskApiTest.php](tests/Feature/Api/TaskApiTest.php): menguji penolakan akses tanpa token (401), pembuatan task + validasi ketat (201 & 422), isolasi data antar member & filter pencarian, hak akses `admin` lintas user, penolakan akses oleh non-pemilik (403), penegakan Sanctum token abilities (403), penolakan transisi status terlarang (422), serta respons 404 untuk resource yang tidak ditemukan.

### 6. Unit Testing
Unit testing berada di `tests/Unit/` untuk menguji logika domain dan otorisasi secara terisolasi:
- [TaskPolicyTest.php](tests/Unit/TaskPolicyTest.php): menguji seluruh method `TaskPolicy` (`viewAny`, `create`, `view`, `update`, `delete`) untuk pemilik, pengguna lain, dan `admin`.
- [TaskDomainTest.php](tests/Unit/TaskDomainTest.php): menggunakan Pest dataset untuk menguji `Task::isOverdue()`, `TaskStatus::canTransitionTo()`, dan `TaskPriority::weight()`.

---

## 5. Hasil Pengujian

Pengujian dijalankan menggunakan perintah:

```bash
php artisan test --compact
```

Hasil eksekusi:
- **Total Test:** 33 passed (0 failed)
- **Total Assertions:** 99
- **Code Style (`vendor/bin/pint --format agent`):** Passed

---

## 6. Cara Menjalankan Proyek Secara Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Untuk menjalankan pengujian:

```bash
php artisan test --compact
```

---

## 7. Bukti Tampilan UI Web & Penjelasan Detail

Selain endpoint RESTful API (`/api/*`), proyek ini menyediakan halaman status web pada `GET /` ([routes/web.php](routes/web.php) & [resources/views/welcome.blade.php](resources/views/welcome.blade.php)) dengan gaya **Liquid Glass** untuk memverifikasi kesiapan server, koneksi database, dan health check secara visual.

### A. Tampilan UI Awal (Full View)

![Tampilan UI Awal](docs/screenshots/ui-overview.jpg)

- **Pengecekan Server & Database Nyata:** Route `GET /` menguji koneksi PDO database (`DB::connection()->getPdo()`) serta menampilkan versi Laravel, versi PHP, dan environment aktif secara real-time.
- **Animasi Pembuka & Latar 3D:** Saat dibuka atau di-refresh, tirai kaca bergelombang slime bergerak naik dari bawah ke atas (`2200ms`), menampakkan latar belakang landscape (`1376x768`) dengan efek *3D parallax* yang mengikuti arah gerak kursor.

### B. Panel Utama Status Layanan — UAS Interoperabilitas (Kotak Kanan)

![Panel Status UAS Interoperabilitas](docs/screenshots/ui-status-card.jpg)

- **Refraksi Optikal & Dispersi Sudut:** Menggunakan filter SVG `<feTurbulence>` + `<feDisplacementMap>` (`#liquid-refraction`) agar objek di belakang kaca tampak membiaskan cahaya, dilengkapi kilau pelangi tipis di sudut tepi kotak serta lensa kursor interaktif yang memudar saat keluar area kartu.
- **4-in-1 Segmented Control & Health Check:** Empat informasi runtime (`Environment`, `Database`, `Laravel`, `PHP`) digabung dalam satu bar dengan slider Liquid Glass berjejak cair (*slime trail*). Tombol **Uji Koneksi Health Check** memanggil `/up` via `fetch()`, menampilkan status HTTP beserta latensi (ms), dan memicu gelombang gelembung 3D di seluruh kotak utama.

### C. Pemutar Musik & Daftar Lagu Liquid Glass (Kotak Kiri Bawah)

![Pemutar Musik Liquid Glass](docs/screenshots/ui-music-player.jpg)

- **Autoplay Terkontrol & Lirik Sliding:** Lagu pertama (*Merry Christmas, Please Don't Call*) otomatis diputar hanya pada kunjungan awal (tidak otomatis berputar saat halaman di-refresh). Lirik tersinkronisasi bergeser ke atas secara halus mengikuti `timeupdate` audio tanpa *flicker*, disertai *seekable progress bar* dalam format menit:detik serta detik berjalan.
- **Daftar Lagu Sliding & Membesar:** Menekan tombol **List** membuka daftar 4 lagu (*Merry Christmas, Please Don't Call*, *Bye x Into You (Altare)*, *Magnolia*, dan *Cinderella ft. Ty Dolla $ign*) dengan animasi kartu membesar dan pil slider aktif.
