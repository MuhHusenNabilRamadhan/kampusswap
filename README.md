# KampusSwap

Marketplace barang bekas antar-mahasiswa (UMY). Backend dan frontend di folder terpisah, dijalankan di 2 terminal.

```
kampusswap/
├─ backend-files/   # file tambahan Laravel (ditempel ke proyek Laravel baru bernama "backend")
├─ frontend/        # Vue 3 + Vite (siap jalan)
├─ PANDUAN_BACKEND.md
└─ README.md
```

## Urutan singkat
1. Siapkan backend: ikuti `PANDUAN_BACKEND.md` (composer create-project, install:api, salin `backend-files/` ke `backend/`, atur .env PostgreSQL, `php artisan migrate --seed`, `php artisan storage:link`).
2. **Terminal 1** (backend): `cd backend && php artisan serve`  → http://localhost:8000
3. **Terminal 2** (frontend): `cd frontend && cp .env.example .env && npm install && npm run dev` → http://localhost:5173

Akun demo (setelah seed): `rina.sari.ft24@mail.umy.ac.id` / `budi.santoso.fisipol23@mail.umy.ac.id`, password `password123`.

## Frontend
- Gambar/logo ada di `frontend/public/images/` (lihat README.txt di dalamnya). Nama file dipetakan di `src/config.js`.
- Alamat API di `frontend/.env` (`VITE_API_URL`).
- Kode fakultas email diatur di backend `config/campus.php` (frontend otomatis mengikuti lewat endpoint `/api/meta`).
