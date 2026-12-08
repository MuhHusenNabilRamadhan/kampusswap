<?php

namespace App\Http\Resources;

use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Pengunjung (belum login) hanya mendapat: foto, judul, deskripsi singkat, kategori, tanda bahaya.
 * Pengguna login mendapat tambahan: harga kasar, status, penjual, prodi, kondisi, dst.
 * Nomor WhatsApp TIDAK PERNAH dikirim di sini.
 *
 * @mixin \App\Models\Item
 */
class ItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user('sanctum');
        $cover = $this->relationLoaded('images') ? $this->images->first() : null;

        $data = [
            'id'                => $this->id,
            'title'             => $this->title,
            'category'          => $this->relationLoaded('category') ? $this->category?->name : null,
            'category_id'       => $this->category_id,
            'short_description' => Str::limit((string) $this->description, 140),
            'cover_url'         => $cover?->url,
            'warning'           => (int) ($this->cycle_reports_count ?? 0) >= (int) config('campus.report_threshold'),
            'created_at'        => $this->created_at?->toIso8601String(),
        ];

        if (!$viewer) {
            return $data;
        }

        return $data + [
            'description'     => $this->description,
            'price'           => $this->price,
            'negotiable'      => $this->negotiable,
            'status'          => $this->status,
            'status_label'    => Item::STATUSES[$this->status] ?? $this->status,
            'condition'       => $this->condition,
            'condition_label' => Item::CONDITIONS[$this->condition] ?? $this->condition,
            'completeness'    => $this->completeness,
            'prodi'           => $this->prodi,
            'cod_point_id'    => $this->cod_point_id,
            'cod_point'       => $this->relationLoaded('codPoint') ? $this->codPoint?->name : null,
            'images'          => $this->relationLoaded('images')
                ? $this->images->map(fn ($i) => ['id' => $i->id, 'url' => $i->url])->values()->all()
                : [],
            'listed_at'       => $this->listed_at?->toIso8601String(),
            'expires_at'      => $this->expires_at?->toIso8601String(),
            'is_expired'      => $this->isExpired(),
            'is_owner'        => $viewer->id === $this->user_id,
            'wishlisted'      => $this->relationLoaded('wishlists') ? $this->wishlists->isNotEmpty() : false,
            'seller'          => $this->relationLoaded('user') && $this->user ? [
                'id'               => $this->user->id,
                'name'             => $this->user->name,
                'prodi'            => $this->user->prodi,
                'angkatan'         => $this->user->angkatan,
                'reports_received' => (int) ($this->user->reports_received_count ?? 0),
            ] : null,
        ];
    }
}
