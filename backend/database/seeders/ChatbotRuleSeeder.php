<?php

namespace Database\Seeders;

use App\Models\ChatbotRule;
use Illuminate\Database\Seeder;

/**
 * Aturan chatbot. Tambah/ubah baris di sini (atau langsung di tabel chatbot_rules)
 * tanpa menyentuh kode program. Priority kecil dicek lebih dulu.
 * Placeholder: {title} {price} {negotiable} {status} {condition} {completeness}
 *              {cod_point} {prodi} {category} {expires}
 */
class ChatbotRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            ['nego', 10, ['nego', 'tawar', 'harga pas', 'kurang dikit', 'bisa kurang'],
                'Harga kasar {price} ({negotiable}). Harga final disepakati langsung dengan penjual.'],
            ['harga', 20, ['harga', 'berapa', 'berapaan'],
                'Harga kasar barang ini {price} ({negotiable}). Harga final disepakati langsung dengan penjual.'],
            ['status', 30, ['masih ada', 'ready', 'tersedia', 'available', 'stok', 'masih dijual'],
                'Status barang saat ini: {status}. Masa tayang sampai {expires}.'],
            ['kondisi', 40, ['kondisi', 'minus', 'lecet', 'mulus', 'rusak', 'cacat', 'bekas'],
                'Kondisi: {condition}. Kelengkapan: {completeness}.'],
            ['kelengkapan', 50, ['lengkap', 'kelengkapan', 'dus', 'box', 'charger', 'aksesoris'],
                'Kelengkapan: {completeness}.'],
            ['cod', 60, ['cod', 'ketemu', 'bertemu', 'lokasi', 'dimana', 'di mana', 'titik'],
                'Titik temu COD: {cod_point}. Waktu pertemuan disepakati lewat WhatsApp dengan penjual.'],
            ['prodi', 70, ['prodi', 'jurusan', 'mata kuliah', 'matkul', 'semester'],
                'Barang ini terkait: {prodi}. Kategori: {category}.'],
            ['masa_tayang', 80, ['sampai kapan', 'kedaluwarsa', 'expired', 'masa tayang'],
                'Postingan ini tayang sampai {expires}.'],
        ];

        foreach ($rules as [$name, $priority, $keywords, $template]) {
            ChatbotRule::updateOrCreate(
                ['name' => $name],
                ['keywords' => $keywords, 'template' => $template, 'priority' => $priority],
            );
        }
    }
}
