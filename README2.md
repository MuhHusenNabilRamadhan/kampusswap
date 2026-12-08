# Berikut panduan lengkapnya, bisa langsung kalian copy. Struktur folder akhirnya:

kampusswap/
  backend-files/   <- file tambahan dari saya
  backend/         <- proyek Laravel (kalian buat di langkah 3)
  frontend/        <- proyek Vue (sudah jadi)
A. Prasyarat

Pasang ini dulu, lalu cek versinya dengan perintah di kolom kanan.

Kebutuhan	Versi	Cek
PHP	8.2 atau lebih baru	php -v
Composer	2.x	composer -V
Node.js	20 atau lebih baru	node -v
PostgreSQL	14 atau lebih baru	psql --version

Ekstensi PHP yang wajib aktif: pdo_pgsql, pgsql, gd, mbstring, fileinfo.

bash
php -m | grep -Ei "pdo_pgsql|gd|mbstring|fileinfo"     # Mac/Linux
php -m | findstr /i "pdo_pgsql gd mbstring fileinfo"     # Windows

Kalau pdo_pgsql atau gd belum muncul:

Windows: buka php.ini, hapus tanda ; di depan extension=pdo_pgsql, extension=pgsql, extension=gd, lalu restart terminal.
Ubuntu/Debian: sudo apt install php-pgsql php-gd php-mbstring php-xml php-curl
Mac (Homebrew): ekstensi pdo_pgsql biasanya sudah ikut PHP. Kalau belum, jalankan brew install php.
B. Instal dan siapkan PostgreSQL

1. Pasang PostgreSQL

Windows: unduh installer dari postgresql.org, lalu catat password user postgres yang kalian isi saat instalasi. Port biarkan 5432.
Mac: brew install postgresql@16 && brew services start postgresql@16
Ubuntu: sudo apt install postgresql && sudo systemctl start postgresql

2. Buat database

bash
psql -U postgres

Lalu di prompt postgres=# ketik:

sql
CREATE DATABASE kampusswap;
\l          -- pastikan kampusswap muncul
\q

Di Ubuntu, kalau psql -U postgres ditolak, pakai sudo -u postgres psql.

3. Cek koneksi

bash
psql -U postgres -h 127.0.0.1 -d kampusswap -c "SELECT 1;"

Kalau keluar angka 1, database siap.

C. Backend (Laravel)

1. Buat proyek Laravel. Jalankan dari folder kampusswap.

bash
composer create-project laravel/laravel backend
cd backend
php artisan install:api

Kalau ditanya “run migrations?”, jawab no. Database belum diatur.

2. Salin file dari backend-files. Kembali ke folder kampusswap dulu (cd ..).

Mac/Linux:

bash
cp -r backend-files/app backend-files/config backend-files/database backend-files/routes backend-files/tests backend/

Windows (PowerShell):

powershell
Copy-Item -Recurse -Force backend-files\app, backend-files\config, backend-files\database, backend-files\routes, backend-files\tests backend\

Dua file bawaan Laravel akan tertimpa: app/Models/User.php dan routes/api.php. Itu memang disengaja.

3. Edit backend/.env. Cari dan ganti bagian database. Versi Laravel baru memakai SQLite secara default, jadi baris DB_* lama harus diganti semuanya.

APP_NAME=KampusSwap
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=kampusswap
DB_USERNAME=postgres
DB_PASSWORD=isi_password_postgres_kalian

FRONTEND_URL=http://localhost:5173
CAMPUS_EMAIL_DOMAIN=mail.umy.ac.id
REPORT_THRESHOLD=3

Tambahkan baris FRONTEND_URL, CAMPUS_EMAIL_DOMAIN, dan REPORT_THRESHOLD di bagian bawah kalau belum ada.

4. Migrasi, isi data awal, lalu jalankan (Terminal 1). Perintah ini dijalankan di dalam folder backend.

bash
cd backend
php artisan config:clear
php artisan migrate
php artisan db:seed --class=CampusSeeder      # kategori, titik COD, aturan chatbot
php artisan db:seed --class=DemoSeeder        # opsional: 2 akun + 5 barang contoh
php artisan storage:link                      # agar foto bisa tampil
php artisan serve                             # http://localhost:8000

Biarkan terminal ini tetap terbuka. Untuk mengecek, buka http://localhost:8000/api/meta di browser. Kalau muncul JSON berisi kategori dan format email, backend sudah jalan.

5. Jalankan test (opsional).

bash
php artisan test

Test memakai SQLite di memori, jadi tidak menyentuh database PostgreSQL kalian. Ekstensi gd dipakai untuk uji unggah foto.

D. Frontend (Vue)

Buka terminal baru (Terminal 2), lalu jalankan:

bash
cd frontend
cp .env.example .env        # Windows: copy .env.example .env
npm install
npm run dev                 # http://localhost:5173

Isi .env frontend:

VITE_API_URL=http://localhost:8000/api

Kalau backend dijalankan di alamat atau port lain, ubah nilai ini lalu restart npm run dev.

Mengganti logo dan gambar: timpa file di frontend/public/images/ dengan nama yang sama (logo.svg, logo-mark.svg, favicon.svg, hero.svg, placeholder.svg). Format PNG juga bisa. Kalau namanya berbeda, ubah daftar di frontend/src/config.js.

E. Menjalankan sehari-hari
Terminal	Folder	Perintah	Alamat
1	backend	php artisan serve	http://localhost:8000
2	frontend	npm run dev	http://localhost:5173

PostgreSQL harus sedang berjalan. Buka di browser alamat 5173.

Akun demo (password password123):

rina.sari.ft24@mail.umy.ac.id
budi.santoso.fisipol23@mail.umy.ac.id
F. Mengubah kode fakultas email

Semua ada di backend/config/campus.php, bagian faculties:

php
'faculties' => [
    'ft'      => 'Fakultas Teknik',
    'fisipol' => 'Fakultas Ilmu Sosial dan Ilmu Politik',
    // tambah atau ubah di sini
],

Format email yang diterima: nama.kodefakultasAngkatan@mail.umy.ac.id. Contohnya muh.husen.ft24@mail.umy.ac.id.

Nama fakultas UMY saya ambil dari Wikipedia, tapi kode singkatannya belum terverifikasi. Cocokkan dengan email mahasiswa yang asli, lalu koreksi daftar ini. Setelah mengubahnya, jalankan php artisan config:clear. Frontend ikut berubah otomatis lewat /api/meta.

G. Daftar endpoint
Method	URL	Login?	Fungsi
GET	/api/meta	tidak	Kategori, titik COD, kondisi, format email
POST	/api/register	tidak	Registrasi (validasi format email kampus)
POST	/api/login	tidak	Login, mengembalikan token
POST	/api/logout	ya	Keluar
GET	/api/me	ya	Profil sendiri
PUT	/api/profile	ya	Ubah profil
GET	/api/items	opsional	Katalog (pengunjung hanya melihat foto dan deskripsi singkat)
GET	/api/items/{id}	ya	Detail barang
GET	/api/my/items	ya	Barang milik saya
POST	/api/items	ya	Posting barang (multipart, images[])
POST	/api/items/{id} + _method=PUT	ya	Ubah barang atau foto
PATCH	/api/items/{id}/status	ya	available atau reserved
POST	/api/items/{id}/extend	ya	Perpanjang 30 hari
DELETE	/api/items/{id}	ya	Hapus
GET, POST	/api/wishlist	ya	Lihat atau tambah wishlist
DELETE	/api/wishlist/{itemId}	ya	Hapus dari wishlist
POST	/api/items/{id}/reports	ya	Laporkan postingan
POST	/api/items/{id}/chatbot	ya	Tanya chatbot
GET	/api/items/{id}/whatsapp	ya	Link wa.me (nomor tidak pernah tampil)
H. Kalau ada error
Gejala	Penyebab dan solusi
could not find driver	pdo_pgsql belum aktif di php.ini. Aktifkan lalu restart terminal.
password authentication failed	DB_PASSWORD di .env salah. Lalu jalankan php artisan config:clear.
database "kampusswap" does not exist	Database belum dibuat. Ulangi bagian B langkah 2.
connection refused ke port 5432	Layanan PostgreSQL belum jalan. Nyalakan lewat brew services atau systemctl, atau lewat Services di Windows.
Error CORS di browser (console)	FRONTEND_URL di .env tidak sama dengan alamat frontend. Perbaiki, lalu php artisan config:clear.
Frontend tidak bisa memanggil API	VITE_API_URL salah, atau backend belum jalan. Cek http://localhost:8000/api/meta.
Foto tidak muncul	Jalankan php artisan storage:link dan pastikan APP_URL sudah benar.
Error 500 tanpa penjelasan	Lihat backend/storage/logs/laravel.log. Pastikan APP_DEBUG=true.
Perubahan .env atau config/ tidak berefek	Jalankan php artisan config:clear.
npm install gagal	Cek node -v (minimal 20). Hapus folder node_modules, lalu ulangi.