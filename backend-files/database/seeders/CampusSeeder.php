<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Data wajib: kategori, titik COD, dan aturan chatbot. Jalankan: php artisan db:seed --class=CampusSeeder */
class CampusSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            CodPointSeeder::class,
            ChatbotRuleSeeder::class,
        ]);
    }
}
