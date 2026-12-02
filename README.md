# DYSA — Dynamic Yield Streaming Audio (Laravel 13)

> **Catatan & Permohonan Maaf untuk Pak Ripaldi**
>
> Mohon maaf sebesar-besarnya kepada **Pak Ripaldi** apabila versi awal yang sempat dilihat/dinilai sebelumnya masih berupa web eksperimen sederhana (*"web gabut"*). Apabila penilaian sudah dilakukan, saya memohon maaf atas keterlambatannya; namun sebagai bentuk tanggung jawab dan pengembangan lanjutan, berikut adalah **versi upgrade lengkap dari aplikasi DYSA (Dynamic Yield Streaming Audio)** yang sudah jauh lebih matang dari sisi arsitektur backend Laravel 13, audio streaming full-track, Web Audio DSP, autentikasi multi-user, dan antarmuka *Monochrome Smoked Glass*.

---

## Daftar Isi

1. [Gambaran Umum & Estetika UI](#1-gambaran-umum--estetika-ui)
2. [Fitur Utama Aplikasi](#2-fitur-utama-aplikasi)
3. [Arsitektur Modular Laravel 13](#3-arsitektur-modular-laravel-13)
4. [Perintah Artisan Khusus DYSA](#4-perintah-artisan-khusus-dysa)
5. [Cara Instalasi & Menjalankan Lokal](#5-cara-instalasi--menjalankan-lokal)
6. [Pengujian Otomatis (Pest PHP & Laravel Pint)](#6-pengujian-otomatis-pest-php--laravel-pint)

---

## 1. Gambaran Umum & Estetika UI

**DYSA (Dynamic Yield Streaming Audio)** adalah aplikasi pemutar musik web bergaya Spotify Web & Apple Music yang dibangun di atas **Laravel 13**, **SQLite**, **Vanilla Web Audio API**, dan **Document Picture-in-Picture API**.

- **Monochrome Smoked Glass:** Seluruh panel kaca menggunakan permukaan arang transparan (`rgba(18, 20, 24, 0.58)`), `backdrop-filter: blur(20px) saturate(110%)`, dan border solid monokrom (`1px solid rgba(255, 255, 255, 0.12)`) tanpa gradasi warna berlebihan di atas wallpaper utama.
- **Responsif Desktop & Mobile (`<= 780px`):** Pada layar kecil, navigasi berubah menjadi *Mobile Bottom Navigation Bar* dengan *slide-over drawer* untuk Koleksi/Playlist dan *Sound Lab*.

---

## 2. Fitur Utama Aplikasi

### A. Full-Track Audio Streaming & HTTP 206 Byte-Range Proxy
- **Multi-Layer Resolver (`FullTrackResolverService`):** Memeriksa cache lokal di `storage/app/public/songs/` serta `public/audio/`, dan mengunduh audio berdurasi penuh melalui `bin/yt-dlp.exe` dengan filter durasi album resmi (`±25 detik`) untuk menghindari intro *music video* yang panjang.
- **HTTP Byte-Range Streaming (`StreamController`):** Endpoint `/stream/proxy/{song}` mendukung `Accept-Ranges: bytes` (`206 Partial Content`) dan header CORS agar *progress bar scrubbing*, *click-to-seek* lirik, dan *Web Audio API* berjalan mulus.

### B. Web Audio DSP ("DYSA Sound Lab") & Picture-in-Picture
- **Vibe & Speed Presets:** `Normal (1.00x)`, `Slowed + Reverb (0.85x + ConvolverNode)`, `Sped Up / Nightcore (1.22x)`, `8D Spatial Audio (StereoPannerNode LFO)`, dan `Karaoke Mode`.
- **10-Band Equalizer & Ambient Mixer:** EQ 10-band (`32Hz`–`16kHz`) dengan preset (*Flat, Bass Boost, Vocal Booster, Pop, Rock, Electronic, R&B, Acoustic, Late Night*), serta generator suara ambient prosedural (*Rain*, *Vinyl Crackle*, *Lo-Fi Warm Hum*), *Crossfade* (0–12 detik), dan *Sleep Timer*.
- **Document Picture-in-Picture (`360×220`):** Mini-player mengambang bergaya *Monochrome Smoked Glass* dengan lirik sinkronisasi live, seekbar, status Like, dan kontrol dua arah.

### C. Lirik `.lrc` Presisi 60fps & Kartu Kutipan
- **Smart Duration-Matched LRCLIB Fetcher (`MetadataFetcherService`):** Memilih kandidat lirik `.lrc` yang durasinya paling mendekati durasi lagu asli dan menghitung `lyrics_offset` awal secara otomatis, dengan fallback multi-source (*LRCLIB Search*, *GDStudio*, *Lyrics.ovh*).
- **Sinkronisasi 60fps (`requestAnimationFrame`):** Lirik bergerak halus mengikuti `currentTime + lyrics_offset` (termasuk saat tempo diubah oleh *Slowed + Reverb* atau *Nightcore*).
- **Kontrol Interaktif:** Tombol `Sync Offset` (`±0.1s` klik, `±0.5s` tahan), modal **Ganti Sumber Lirik**, *click-to-seek* ke baris lirik, serta **Share Quote** yang mengekspor kartu kutipan lirik ke PNG via `<canvas>`.

### D. Auto-Fetch Profil Artis & Katalog Populer
- **Profil Artis Otomatis (`ArtistInfoService`):** Mengambil biografi dari Wikipedia (`id.wikipedia.org` / `en.wikipedia.org`), foto HD dan jumlah pendengar dari Deezer API, serta genre dari iTunes API, lalu men-cache foto ke `storage/app/public/artists/`.
- **Katalog Siap Putar (`CatalogSeeder`):** Mengisi katalog lagu populer Indonesia & Internasional dengan filter anti-karaoke/cover, Smart Mixes (*On Repeat*, *Baru Ditambahkan*, *DYSA Chill Mix*, *Liked Songs Radio*), dan *4-Grid Mosaic Cover* untuk playlist.

### E. Autentikasi Multi-User & Manajemen Playlist
- **Auth Modal (`AuthController`):** Mendukung **Register**, **Login**, **Logout**, serta 1-klik **"Masuk sebagai Akun Demo"** dengan isolasi data `Playlist`, `LikedSong`, dan `PlayHistory` per pengguna.
- **Playlist & Album:** Buat/hapus playlist, tambah lagu dari menu klik-kanan (*Tambah ke Playlist*), hapus lagu dari playlist, *drag-and-drop reorder* urutan lagu, bagikan playlist via `/playlist/{shareToken}`, Follow/Unfollow artis, dan halaman Detail Album.

---

## 3. Arsitektur Modular Laravel 13

| Direktori / File                                      | Peran                                                                   |
| ----------------------------------------------------- | ----------------------------------------------------------------------- |
| `app/Services/FullTrackResolverService.php`           | Resolver audio penuh (cache lokal + `bin/yt-dlp.exe` filter durasi)     |
| `app/Services/MusicCatalogService.php`                | Katalog trending, pencarian iTunes + filter anti-karaoke, simpan instan |
| `app/Services/MetadataFetcherService.php`             | Fetcher cover HD lokal & pencocokan durasi lirik `.lrc` (LRCLIB)        |
| `app/Services/ArtistInfoService.php`                  | Auto-fetch biografi Wikipedia, foto HD Deezer, & cache lokal            |
| `app/Http/Controllers/StreamController.php`           | Endpoint streaming HTTP `206 Partial Content` (`/stream/proxy/{song}`)  |
| `app/Http/Controllers/Dysa/PlayerController.php`      | Boot state SPA, metadata lagu, lirik, info artis, like, & play history  |
| `app/Http/Controllers/Dysa/PlaylistController.php`    | CRUD playlist, tambah/hapus lagu, reorder posisi, & otorisasi pemilik   |
| `app/Http/Controllers/Dysa/SearchController.php`      | Live search gabungan database lokal + katalog online                    |
| `app/Http/Controllers/Dysa/AuthController.php`        | Login, Register, Demo Login, & Logout berbasis session                  |
| `resources/css/liquid-glass.css` & `public/assets/`   | Stylesheet *Monochrome Smoked Glass* & responsive mobile drawers        |
| `resources/js/dysa-audio-engine.js` & `public/assets/`| Dual-deck Web Audio DSP engine, 60fps lyric sync, PiP, & SPA state      |
| `resources/views/components/` & `partials/views/`     | Komponen Blade modular (navbar, sidebars, player bar, modals, views)    |

> Modul REST API praktikum sebelumnya (Task Management API `/api/tasks` & `/api/auth` beserta [report.md](report.md)) tetap dipertahankan di dalam proyek ini.

---

## 4. Perintah Artisan Khusus DYSA

- **`php artisan dysa:sync-artists`** — Menyinkronkan biografi, foto profil HD, genre, dan asal seluruh artis dari Wikipedia & Deezer (gunakan `--force` untuk memperbarui ulang semua).
- **`php artisan dysa:prewarm-cache --limit=20`** — Mengunduh audio penuh lagu-lagu katalog ke `storage/app/public/songs/` agar pemutaran pertama langsung instan.

---

## 5. Cara Instalasi & Menjalankan Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan dysa:sync-artists
php artisan serve
```

> Untuk mengunduh full-track audio lokal otomatis, pastikan `bin/yt-dlp.exe` tersedia di folder `bin/`.

---

## 6. Pengujian Otomatis (Pest PHP & Laravel Pint)

Seluruh fitur utama (homepage, pencarian terpadu, playlist CRUD & isolasi multi-user, HTTP 206 Range streaming, pencocokan durasi LRCLIB, profil artis, dan filter anti-karaoke) diuji dengan **Pest PHP** dan diformat dengan **Laravel Pint**:

```bash
vendor/bin/pint --format agent
php artisan test --compact
```
