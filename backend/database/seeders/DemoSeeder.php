<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CodPoint;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk mencoba tampilan (tanpa foto). Jalankan SETELAH CampusSeeder:
 *   php artisan db:seed --class=DemoSeeder
 * Akun: rina.sari.ft24@mail.umy.ac.id dan budi.santoso.fisipol23@mail.umy.ac.id, password: password123
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CampusSeeder::class);

        $rina = User::firstOrCreate(['email' => 'rina.sari.ft24@mail.umy.ac.id'], [
            'name' => 'Rina Sari', 'password' => 'password123', 'prodi' => 'Teknik Informatika',
            'whatsapp' => '6281234567890', 'angkatan' => 2024, 'fakultas' => 'ft',
        ]);
        User::firstOrCreate(['email' => 'budi.santoso.fisipol23@mail.umy.ac.id'], [
            'name' => 'Budi Santoso', 'password' => 'password123', 'prodi' => 'Ilmu Pemerintahan',
            'whatsapp' => '6281298765432', 'angkatan' => 2023, 'fakultas' => 'fisipol',
        ]);

        $cat = fn (string $name) => Category::where('name', $name)->value('id');
        $cod = CodPoint::orderBy('id')->value('id');

        $items = [
            ['Buku Kalkulus Edisi 9 (Purcell)', 'Buku & Modul', 'Buku kuliah Kalkulus, masih bersih, ada sedikit coretan pensil di bab 3.', 85000, 'bekas_layak', 'Buku saja, tanpa kunci jawaban', 'Teknik Informatika'],
            ['Kipas Angin Mini USB', 'Elektronik', 'Kipas meja mini, tiga kecepatan, cocok untuk kamar kos.', 40000, 'seperti_baru', 'Unit + kabel USB', null],
            ['Rak Buku Kayu 4 Susun', 'Perabot & Perlengkapan Kos', 'Rak kayu ringan, mudah dibongkar pasang. Ambil sendiri di kos.', 120000, 'bekas_layak', 'Rak + baut lengkap', null],
            ['Jas Lab Putih Size M', 'Alat Praktikum', 'Jas lab dipakai satu semester, sudah dicuci.', 35000, 'bekas_layak', 'Jas saja', 'Teknik Elektro'],
            ['Kalkulator Scientific Casio fx-991', 'Elektronik', 'Berfungsi normal, layar jernih, baterai baru diganti.', 150000, 'seperti_baru', 'Kalkulator + cover', null],
        ];

        foreach ($items as [$title, $category, $desc, $price, $condition, $completeness, $prodi]) {
            Item::firstOrCreate(['user_id' => $rina->id, 'title' => $title], [
                'category_id' => $cat($category), 'cod_point_id' => $cod, 'description' => $desc,
                'price' => $price, 'negotiable' => true, 'condition' => $condition,
                'completeness' => $completeness, 'prodi' => $prodi, 'status' => 'available',
                'listed_at' => now(), 'expires_at' => now()->addDays((int) config('campus.listing_days')),
            ]);
        }
    }
}
