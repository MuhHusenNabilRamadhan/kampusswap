<?php

namespace Database\Seeders;

use App\Models\CodPoint;
use Illuminate\Database\Seeder;

class CodPointSeeder extends Seeder
{
    /** Daftar titik temu resmi (formalitas). Ganti dengan nama lokasi kampus yang sebenarnya. */
    public function run(): void
    {
        foreach ([
            'Perpustakaan Pusat', 'Kantin Pusat', 'Lobi Fakultas', 'Dekat Pos Satpam Gerbang Utama', 'Masjid Kampus (selasar)',
        ] as $name) {
            CodPoint::firstOrCreate(['name' => $name]);
        }
    }
}
