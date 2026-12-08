<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Buku & Modul', 'Elektronik', 'Perabot & Perlengkapan Kos', 'Pakaian & Almamater',
            'Alat Praktikum', 'Kendaraan', 'Lainnya',
        ] as $name) {
            Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
