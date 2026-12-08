<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Item extends Model
{
    use SoftDeletes;

    public const CONDITIONS = [
        'baru'         => 'Baru',
        'seperti_baru' => 'Seperti baru',
        'bekas_layak'  => 'Bekas layak pakai',
        'rusak_ringan' => 'Rusak ringan',
    ];

    public const STATUSES = [
        'available' => 'Tersedia',
        'reserved'  => 'Dipesan',
    ];

    protected $fillable = [
        'user_id', 'category_id', 'cod_point_id', 'title', 'description', 'price',
        'negotiable', 'condition', 'completeness', 'prodi', 'status', 'listed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'price'      => 'integer',
            'negotiable' => 'boolean',
            'listed_at'  => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function codPoint(): BelongsTo
    {
        return $this->belongsTo(CodPoint::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class)->orderBy('id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** Hanya barang yang masih dalam masa tayang. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('items.expires_at', '>', now());
    }

    /**
     * Hitung laporan pada siklus tayang saat ini (sejak listed_at).
     * Hasil: atribut cycle_reports_count.
     */
    public function scopeWithCycleReports(Builder $query): Builder
    {
        return $query->withCount(['reports as cycle_reports_count' => function ($q) {
            $q->whereColumn('reports.created_at', '>=', 'items.listed_at');
        }]);
    }
}
