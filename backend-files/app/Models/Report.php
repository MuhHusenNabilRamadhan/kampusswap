<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    public const TYPES = [
        'penipuan'         => 'Penipuan',
        'tidak_sesuai'     => 'Barang tidak sesuai / rusak',
        'konten_terlarang' => 'Konten terlarang',
        'lainnya'          => 'Lainnya',
    ];

    protected $fillable = ['item_id', 'reporter_id', 'seller_id', 'type', 'note'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
