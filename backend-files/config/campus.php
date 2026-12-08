<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validasi email kampus (hanya validasi FORMAT, tanpa OTP)
    |--------------------------------------------------------------------------
    | Format: nama.kodefakultasAngkatan@domain
    | Contoh: muh.husen.ft24@mail.umy.ac.id
    |         (nama 1-4 kata dipisah titik, kode fakultas "ft", angkatan "24")
    */
    'email_domain' => env('CAMPUS_EMAIL_DOMAIN', 'mail.umy.ac.id'),

    /*
    | Daftar kode fakultas yang diterima di email.
    | PENTING: nama fakultas UMY mengacu pada daftar resmi fakultas UMY, tetapi
    | KODE-nya (fai, feb, fh, ...) belum bisa diverifikasi ke sumber resmi.
    | Cocokkan dengan email mahasiswa yang sebenarnya, lalu tambah/ubah di sini.
    | Tidak perlu mengubah kode program lain.
    */
    'faculties' => [
        'fai'     => 'Fakultas Agama Islam',
        'feb'     => 'Fakultas Ekonomi dan Bisnis',
        'fh'      => 'Fakultas Hukum',
        'fisipol' => 'Fakultas Ilmu Sosial dan Ilmu Politik',
        'fkik'    => 'Fakultas Kedokteran dan Ilmu Kesehatan',
        'fkg'     => 'Fakultas Kedokteran Gigi',
        'fpb'     => 'Fakultas Pendidikan dan Humaniora',
        'fp'      => 'Fakultas Pertanian',
        'ft'      => 'Fakultas Teknik',
        'fpsi'    => 'Fakultas Psikologi',
        'pasca'   => 'Program Pascasarjana',
        'vokasi'  => 'Program Vokasi',
    ],

    // Masa tayang postingan (hari)
    'listing_days' => 30,

    // Jumlah laporan dari akun BERBEDA agar tanda bahaya muncul (2-3)
    'report_threshold' => (int) env('REPORT_THRESHOLD', 3),

    'max_images' => 5,

    // Kata yang ditolak saat posting (judul / deskripsi)
    'forbidden_words' => [
        'joki', 'jasa tugas', 'obat', 'narkoba', 'miras', 'senjata', 'judi', 'togel',
    ],

    // Dipakai untuk membuat link di pesan WhatsApp
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
];
