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
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",Dynamic Yield Streaming Audio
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

Selain menyediakan endpoint RESTful API di bawah prefix `/api/*`, aplikasi ini juga dilengkapi antarmuka web pada route utama (`GET /` di [routes/web.php](routes/web.php) dan [resources/views/welcome.blade.php](resources/views/welcome.blade.php)) untuk memverifikasi secara visual bahwa server Laravel, koneksi database, dan layanan health-check berjalan dengan normal.

### A. Tampilan UI Awal (Full View)

![Tampilan UI Awal](docs/screenshots/ui-overview.jpg)

**Penjelasan Teknis & Fungsional:**

- **Verifikasi Server & Database Real-Time:** Saat route `GET /` diakses, backend menjalankan `DB::connection()->getPdo()` di dalam blok `try-catch` serta membaca versi Laravel, versi PHP, dan _environment_ aktif secara langsung (tanpa data statis/palsu) untuk dikirim ke tampilan.
- **Animasi Pembuka (_Liquid Glass Slime Intro_):** Ketika halaman pertama kali dibuka atau dimuat ulang, tirai kaca transparan dengan tepi gelombang SVG (`#slime-intro`) langsung bergerak naik dari bawah ke atas (`2200ms`, `0ms` delay) bersamaan dengan kemunculan elastis panel utama.
- **Latar Belakang 3D Parallax:** Gambar latar [hero-bg.jpg](public/images/hero-bg.jpg) telah melalui proses rotasi dari orientasi potret ke landscape serta _upscaling_ menjadi resolusi `1376x768` (16:9) agar tajam di layar desktop. Lapisan latar (`.bg-3d-layer`) bergerak dan miring secara halus dalam ruang 3D (`perspective(1200px)`, `translate3d`, `rotateX/rotateY`) mengikuti posisi kursor pengguna.
- **Tata Letak Responsif:** Pada layar desktop, panel status diletakkan di sisi kanan dan pemutar musik di kiri bawah sehingga fokus visual latar belakang di sisi kiri-tengah tetap terjaga; pada layar kecil (`max-width: 1024px`), kedua komponen otomatis tersusun vertikal agar tetap nyaman dibaca.

---

### B. Panel Utama Status Layanan — UAS Interoperabilitas (Kotak Kanan)

![Panel Status UAS Interoperabilitas](docs/screenshots/ui-status-card.jpg)

**Penjelasan Teknis & Fungsional:**

- **Efek _Liquid Glass_ Refraktif & Dispersi Sudut:** Panel utama (`#glass-card`) menggunakan filter SVG `<feTurbulence>` dan `<feDisplacementMap>` (`#liquid-refraction`, `scale="44"`) yang dipadukan dengan `blur(1.2px)` ringan sehingga objek di belakang kaca tampak mengalami pembiasan cahaya seperti efek optik di balik air, ditambah tepi pelangi tipis (_chromatic prism rim_) khusus di sudut berlawanan menggunakan `mask-composite: exclude`.
- **Kursor Lensa _Liquid Glass_:** Di dalam area panel utama, elemen `.cursor-liquid-orb` mengikuti pergerakan pointer secara halus menggunakan _linear interpolation_ (`requestAnimationFrame`) dan memudar keluar (_fade out_) secara bertahap ketika kursor meninggalkan batas panel.
- **4-in-1 Segmented Control (`Environment`, `Database`, `Laravel`, `PHP`):** Keempat informasi runtime digabungkan dalam satu bar membulat (`.meta-segmented`). Saat salah satu item dipilih, pil kaca `.meta-slider` meluncur mulus ke item target disertai jejak cairan sementara (`.meta-slider-trail`) yang meregang dan menyatu kembali.
- **Pengujian Koneksi Langsung (`/up`) & Animasi Gelembung 3D:** Tombol abu-abu kaca **Uji Koneksi Health Check** mengirim request asinkron `fetch('/up')` ke endpoint health-check bawaan Laravel, menampilkan status HTTP beserta latensi respons dalam milidetik (`ms`), sekaligus memicu tetesan air dan gelombang gelembung 3D yang menyebar di dalam panel utama disertai reaksi goyang 3D fisik pada kotak.
- **Ringkasan Endpoint API:** Menampilkan daftar endpoint utama (`/api/auth/register`, `/api/auth/login`, dan `/api/tasks`) sebagai referensi cepat bagi penguji API.

---

### C. Pemutar Musik & Daftar Lagu _Liquid Glass_ (Kotak Kiri Bawah)

![Pemutar Musik Liquid Glass](docs/screenshots/ui-music-player.jpg)

**Penjelasan Teknis & Fungsional:**

- **Konsistensi Gaya _Liquid Glass_:** Kotak pemutar musik (`.music-glass`) menerapkan shader SVG `#liquid-refraction`, sudut membulat (`30px`), dan aksen dispersi pelangi sudut yang seragam dengan panel utama.
- **Kontrol Autoplay Cerdas (Buka Pertama vs Refresh):** Menggunakan Navigation Timing API (`performance.getEntriesByType('navigation')[0].type === 'reload'`), lagu pertama **Merry Christmas, Please Don't Call** disetel untuk otomatis diputar hanya saat halaman pertama kali dibuka (`navigate`), dan tidak otomatis berputar saat halaman di-refresh (`reload`) sehingga pengguna tetap memiliki kendali penuh.
- **Lirik Tersinkronisasi Tanpa _Flicker_:** Seluruh baris lirik dirender ke dalam `.music-lyrics-track` dan disinkronkan dengan event `timeupdate` dari elemen `<audio>`. Trek lirik hanya digeser secara vertikal (`translate3d`) ketika indeks baris aktif benar-benar berubah, menghasilkan transisi _slide_ ke atas yang halus dengan gradasi _mask_ di tepi atas dan bawah.
- **Bar Durasi & Penunjuk Detik:** _Progress bar_ interaktif (`<input type="range">`) memungkinkan pengguna melompat ke bagian lagu mana pun (_seeking_), disertai penunjuk waktu berjalan dalam format `menit:detik (X dtk)` dan total durasi lagu.
- **Daftar Lagu _Sliding_ & Membesar:** Menekan tombol **List** memperbesar kartu musik secara elastis dan membuka daftar 4 lagu lokal dari `public/audio/` (_Merry Christmas, Please Don't Call_, _Bye x Into You (Altare)_, _Magnolia_, dan _Cinderella ft. Ty Dolla $ign_) dengan pil slider aktif yang berpindah mulus saat lagu diganti.

---

### D. Perombakan Tampilan Profesional — DYSA (Dynamic Yield Streaming Audio)

> **Catatan & Permohonan Maaf kepada Pak Ripaldi:**
> Perombakan antarmuka dan sistem ini dilakukan secara profesional untuk memenuhi kebutuhan **UAS**. Apabila versi web sebelumnya sempat sudah dinilai, saya memohon maaf sebesar-besarnya atas keterlambatan pembaruan ini, dan menyampaikan bahwa versi web terbaru (**DYSA — Dynamic Yield Streaming Audio**) yang jauh lebih lengkap, fungsional, dan terstruktur kini telah tersedia pada repository ini.

#### 1. Tampilan Now Playing, Lirik Sinkronisasi 60fps & Kartu Tentang Artis

![DYSA Now Playing & Lirik Sinkronisasi](docs/screenshots/dysa-now-playing.jpg)

#### 2. Tampilan Beranda (Smart Mixes, Mosaic Cover & Trending Hits)

![DYSA Beranda & Smart Mixes](docs/screenshots/dysa-home.jpg)

#### 3. Tampilan Profil, Statistik Mendengarkan & Daftar Artis Terpadu

![DYSA Profil & Statistik Mendengarkan](docs/screenshots/dysa-profile.jpg)

**Penjelasan & Fitur Utama pada Versi Profesional:**

a) **Estetika _Monochrome Smoked Glass_ & Tata Letak Terstruktur:** Seluruh antarmuka dirombak dari tampilan awal menjadi kaca monokrom gelap (`rgba(18, 20, 24, 0.58)` dengan `backdrop-filter: blur(20px)` dan border tipis `1px solid rgba(255, 255, 255, 0.12)`) di atas *wallpaper* asli `hero-bg.jpg`. Pendekatan ini membuat teks, daftar lagu, dan kontrol pemutar jauh lebih tajam dan nyaman dibaca, sekaligus responsif di layar HP melalui *mobile bottom navigation* dan *slide-over drawer*.

b) **Full-Track Audio Streaming & HTTP 206 Byte-Range:** Aplikasi tidak lagi terbatas pada klip preview 30 detik, melainkan mendukung pemutaran lagu penuh dari awal hingga akhir melalui `FullTrackResolverService` dan endpoint `/stream/proxy/{song}` di `StreamController` dengan header `Accept-Ranges: bytes` (`206 Partial Content`) sehingga pengguna dapat menggeser *progress bar* (*seeking*) dan melompat ke detik mana pun secara instan.

c) **Web Audio DSP (_DYSA Sound Lab_) & Document Picture-in-Picture:** Tersedia panel pengolahan audio real-time berbasis Web Audio API yang mencakup 10-Band Equalizer, preset *Slowed + Reverb*, *Sped Up / Nightcore*, *8D Spatial Audio*, *Karaoke Mode*, serta *Ambient Mixer* prosedural (*Rain*, *Vinyl Crackle*, *Lo-Fi*). Pengguna juga dapat membuka mini-player mengambang *Picture-in-Picture* (`360×220`) lengkap dengan lirik live dan kontrol dua arah.

d) **Lirik `.lrc` Presisi 60fps & Auto-Fetch Profil Artis:** Lirik lagu disinkronkan pada 60fps menggunakan `requestAnimationFrame` dengan fitur `Sync Offset` (`±0.1s` / `±0.5s`), pencocokan durasi LRCLIB, modal **Ganti Sumber Lirik**, dan **Share Quote** PNG. Di sisi informasi artis, `ArtistInfoService` dan perintah `php artisan dysa:sync-artists` otomatis mengambil biografi Wikipedia, foto HD Deezer, genre, asal, serta jumlah pendengar bulanan ke kartu **Tentang Artis** dan halaman detail artis.

e) **Sistem Multi-User, Smart Mixes & Manajemen Playlist Lengkap:** Aplikasi kini mendukung autentikasi penuh (Register, Login, 1-klik Akun Demo, dan Logout) dengan isolasi data *Playlist*, *Liked Songs*, dan *Play History* per pengguna. Pengguna juga dapat membuat/menghapus playlist, menambah lagu dari menu klik-kanan, menyusun ulang urutan lagu via *drag-and-drop*, membagikan playlist dengan *share token*, membuka halaman detail album, serta memutar kurasi *Smart Mixes* di Beranda.
