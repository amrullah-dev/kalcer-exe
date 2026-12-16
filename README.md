# KALCER.EXE

Website komik **"KALCER.EXE — Kisah Programmer Anti-Kaku"**: slice-of-life seorang programmer bernama Yuka dengan gaya streetwear skena. Dibangun dengan PHP + MySQL polos (tanpa framework), lengkap dengan halaman pembaca, panel admin, dan tooling pengolah gambar komik.

**Lihat website: https://kalcer.gt.tc/**

![Beranda](docs/screenshots/beranda-lengkap.png)

## Fitur

**Untuk pembaca**
- Beranda dengan hero, kartu keunggulan, dan 3 chapter terbaru.
- Karakter hero yang miring 3D mengikuti kursor, plus animasi muncul bertahap saat di-scroll (berulang naik dan turun).
- Daftar semua chapter dan pembaca vertikal (scroll) dengan tombol Sebelumnya/Selanjutnya dan pemilih chapter.
- Mode gelap (default) dan terang, tersimpan di `localStorage`.
- Menu hamburger di HP dan animasi loading (Yuka berlari) saat pindah halaman.
- Menghormati `prefers-reduced-motion`.

**Untuk admin** (`/admin/`)
- Login aman, CRUD komik dan chapter, upload banyak halaman sekaligus, ubah urutan dan hapus halaman.
- Upload gambar divalidasi (JPG/PNG/WebP, maks 10 MB).

## Tampilan

Demo langsung: [kalcer.gt.tc](https://kalcer.gt.tc/)

| Daftar chapter | Pembaca |
|---|---|
| ![Daftar chapter](docs/screenshots/daftar-chapter.png) | ![Pembaca episode](docs/screenshots/baca-episode.png) |

| Beranda (HP) | Menu hamburger (HP) |
|---|---|
| <img src="docs/screenshots/beranda-mobile.jpg" width="280" alt="Beranda di HP"> | <img src="docs/screenshots/menu-mobile.jpg" width="280" alt="Menu hamburger di HP"> |

## Teknologi

| Bagian | Pilihan |
|---|---|
| Backend | PHP 8.2, PDO (prepared statements), tanpa framework |
| Database | MySQL / MariaDB (`utf8mb4`) |
| Frontend | HTML, CSS polos (token desain di CSS variables), JavaScript vanilla |
| Font | Erica One, Raleway, Source Code Pro (Google Fonts) |
| Gambar | PHP GD dengan dukungan WebP (hanya untuk tools) |

Tidak ada dependensi Composer atau npm.

## Menjalankan secara lokal (XAMPP)

Prasyarat: XAMPP dengan PHP 8.2+, MySQL/MariaDB, dan ekstensi `pdo_mysql`. Ekstensi `gd` (dengan WebP) hanya perlu untuk `tools/`.

1. Letakkan proyek di `C:\xampp\htdocs\KOMIK`, lalu jalankan Apache dan MySQL.
2. Salin konfigurasi:

   ```powershell
   Copy-Item .env.example .env
   ```

   Sesuaikan `DB_*` jika perlu. `APP_BASE_PATH=/KOMIK` untuk XAMPP; kosongkan jika situs ada di root domain.
3. Buat database dan isi datanya:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 -e "source database/schema.sql"
   ```

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 -e "source database/seed.sql"
   ```

4. Buka http://localhost/KOMIK/.

### Membuat akun admin

Belum ada akun bawaan. Buat sendiri (password minimal 10 karakter):

```powershell
C:\xampp\php\php.exe tools\create-admin.php namaadmin
```

Lalu login di http://localhost/KOMIK/admin/login.php.

## Struktur proyek

```
index.php, komik.php, baca.php   Halaman publik
admin/                           Panel admin
partials/                        Potongan template (header, footer, hero, ...)
src/                             bootstrap, env, db, helpers, auth, validasi, uploader, repository
assets/                          css, js (app.js, motion.js, admin.js), gambar, sprite karakter
database/                        schema.sql, seed.sql
tools/                           skrip CLI pengolah gambar dan akun admin
uploads/                         halaman komik (WebP); PHP dinonaktifkan di folder ini
docs/screenshots/                tangkapan layar untuk README
```

## Tools (CLI)

| Skrip | Fungsi |
|---|---|
| `tools/create-admin.php <username>` | Membuat akun admin atau mereset passwordnya. |
| `tools/crop-page-header.php <src> <dst.webp>` | Memotong header (logo dan pita episode) dari halaman komik, hasil WebP. |
| `tools/remove-continue-box.php <src> <dst.png>` | Menghapus kotak "Bersambung" di pojok halaman dan menyambung ulang gambarnya. |
| `tools/slice-sprites.php` | Memotong sprite sheet karakter menjadi PNG transparan per pose. |

### Menambah episode baru

1. Simpan 3 gambar halaman di `komik/episode-NN/` (folder ini di-ignore git).
2. Potong header tiap halaman:

   ```powershell
   C:\xampp\php\php.exe tools\crop-page-header.php "komik\episode-NN\Bagian 1.jpeg" "uploads\kalcer-exe\epNN-judul\01.webp"
   ```

3. Tambahkan chapter dan halamannya lewat panel admin (atau `INSERT` ke `chapters` dan `chapter_pages`), lalu sesuaikan `database/seed.sql`.

## Keamanan

- Password di-hash dengan bcrypt; ID sesi diregenerasi saat login; cookie `HttpOnly` + `SameSite=Strict`; sesi kedaluwarsa setelah 2 jam tidak aktif.
- Semua request POST admin dilindungi token CSRF.
- Pembatasan login: 5 kali gagal per 15 menit per IP.
- Query memakai prepared statements; output di-escape dengan `e()`.
- Upload divalidasi lewat MIME (`finfo`) dan `getimagesize`, nama file diacak, dan eksekusi PHP/HTML di `uploads/` ditolak lewat `.htaccess`.
- `.env`, `src/`, `partials/`, `database/`, `tools/`, dan `komik/` tidak bisa diakses dari browser.

## Deploy ke hosting PHP + MySQL (mis. InfinityFree)

1. Buat database MySQL lewat panel hosting, lalu impor `database/schema.sql` dan `database/seed.sql` melalui phpMyAdmin. Hapus baris `CREATE DATABASE` dan `USE` jika hosting tidak mengizinkannya.
2. Upload semua file ke `htdocs/` (kecuali `tools/`, `database/`, dan `.git`), dan buat `.env` berisi kredensial database dari panel. Kosongkan `APP_BASE_PATH` jika situs ada di root domain.
3. Buat akun admin. Di hosting tanpa terminal, gunakan skrip sekali pakai yang dihapus setelah dipakai.

Catatan:
- Pastikan tabel memakai `utf8mb4`. Skema di repo sudah menetapkannya; tanpa itu huruf Jepang (カルチャー) akan tampil sebagai `?`.
- Folder `uploads/` berisi `.htaccess` yang sengaja minimal supaya diterima hosting gratis.
- Vercel tidak cocok untuk proyek ini karena tidak menjalankan PHP secara bawaan dan tidak menyediakan MySQL.

## Catatan git

`.env`, `komik/` (file asli komik), dan `deploy/` (paket upload hosting) di-ignore. Halaman komik hasil olahan di `uploads/kalcer-exe/` ikut di-commit.

## Hak cipta dan lisensi

Komik, karakter, dan ilustrasi milik pemilik proyek. Lisensi kode belum ditentukan.
