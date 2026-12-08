# Backend KampusSwap (Laravel API + PostgreSQL)

Folder ini berisi **file tambahan** yang disalin ke proyek Laravel baru. Hasil akhirnya:

```
kampusswap/
  backend/    <- proyek Laravel (dibuat langkah 1, lalu diisi file dari backend-files)
  frontend/   <- proyek Vue (sudah jadi)
```

Prasyarat: PHP 8.2+ (ekstensi `pdo_pgsql`, `gd`, `mbstring`), Composer, PostgreSQL.

## 1. Buat proyek Laravel

```bash
cd kampusswap
composer create-project laravel/laravel backend
cd backend
php artisan install:api        # memasang Sanctum + routes/api.php (jawab "no" jika diminta migrate)
```

## 2. Salin file dari `backend-files`

Mac/Linux (jalankan dari folder `kampusswap`):
```bash
cp -r backend-files/app backend-files/config backend-files/database backend-files/routes backend-files/tests backend/
```
Windows (PowerShell, dari folder `kampusswap`):
```powershell
Copy-Item -Recurse -Force backend-files\app, backend-files\config, backend-files\database, backend-files\routes, backend-files\tests backend\
```
File bawaan yang akan tertimpa: `app/Models/User.php` dan `routes/api.php`.
Setelah itu folder `backend-files` boleh dihapus.

## 3. Siapkan database PostgreSQL

```bash
psql -U postgres -c "CREATE DATABASE kampusswap;"
```

Edit `backend/.env`:

```
APP_NAME=KampusSwap
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kampusswap
DB_USERNAME=postgres
DB_PASSWORD=isi_password_postgres

FRONTEND_URL=http://localhost:5173
CAMPUS_EMAIL_DOMAIN=mail.umy.ac.id
REPORT_THRESHOLD=3
```

## 4. Migrasi, data awal, dan jalankan (Terminal 1)

```bash
php artisan migrate
php artisan db:seed --class=CampusSeeder      # kategori, titik COD, aturan chatbot
php artisan db:seed --class=DemoSeeder        # (opsional) 2 akun + 5 barang contoh
php artisan storage:link                      # agar foto bisa diakses
php artisan serve                             # http://localhost:8000
```

Akun demo (password `password123`): `rina.sari.ft24@mail.umy.ac.id` dan `budi.santoso.fisipol23@mail.umy.ac.id`.

## 5. Menjalankan test

```bash
php artisan test
```
Test memakai SQLite in-memory bawaan Laravel (`phpunit.xml`); butuh ekstensi `gd` untuk uji unggah foto.

---

## Menyesuaikan kode fakultas email

Semua ada di `config/campus.php` > `faculties`. Format email: `nama.kodefakultasAngkatan@domain`.

```php
'faculties' => [
    'ft'      => 'Fakultas Teknik',
    'fisipol' => 'Fakultas Ilmu Sosial dan Ilmu Politik',
    // tambah / ubah kode di sini, contoh: 'fkik' => '...'
],
```

**Penting:** nama fakultas UMY mengacu pada daftar fakultas UMY, tetapi **kode singkatannya belum terverifikasi
ke sumber resmi** (tidak ada dokumen publik yang bisa dirujuk). Cocokkan dengan email mahasiswa nyata
lalu koreksi daftar ini. Perubahan tidak butuh mengubah kode lain, dan `GET /api/meta` otomatis memberi
frontend daftar terbaru untuk petunjuk di halaman registrasi.

## Daftar endpoint

| Method | URL | Login? | Fungsi |
|---|---|---|---|
| GET | `/api/meta` | tidak | Kategori, titik COD, kondisi, format email |
| POST | `/api/register` | tidak | Registrasi (validasi format email kampus) |
| POST | `/api/login` | tidak | Login, mengembalikan token |
| POST | `/api/logout` | ya | Keluar |
| GET | `/api/me` | ya | Profil sendiri |
| PUT | `/api/profile` | ya | Ubah profil |
| GET | `/api/items` | opsional | Katalog (pengunjung: foto + deskripsi singkat saja) |
| GET | `/api/items/{id}` | ya | Detail barang |
| GET | `/api/my/items` | ya | Barang milik saya (termasuk kedaluwarsa) |
| POST | `/api/items` | ya | Posting barang (multipart, `images[]`) |
| POST | `/api/items/{id}` + `_method=PUT` | ya | Ubah barang / tambah-hapus foto |
| PATCH | `/api/items/{id}/status` | ya | `available` / `reserved` |
| POST | `/api/items/{id}/extend` | ya | Perpanjang 30 hari |
| DELETE | `/api/items/{id}` | ya | Hapus (soft delete) |
| GET / POST | `/api/wishlist` | ya | Daftar / tambah wishlist |
| DELETE | `/api/wishlist/{itemId}` | ya | Hapus dari wishlist |
| POST | `/api/items/{id}/reports` | ya | Laporkan postingan |
| POST | `/api/items/{id}/chatbot` | ya | Tanya chatbot (`message`) |
| GET | `/api/items/{id}/whatsapp` | ya | Link `wa.me` (nomor tidak pernah tampil) |

## Jika ada error

- Log otomatis: `backend/storage/logs/laravel.log`
- Pastikan `APP_DEBUG=true` di `.env` saat pengembangan agar halaman error menampilkan baris penyebab.
- Setelah mengubah `.env` atau `config/`: `php artisan config:clear`
- Foto tidak muncul: jalankan `php artisan storage:link` dan pastikan `APP_URL` benar.
