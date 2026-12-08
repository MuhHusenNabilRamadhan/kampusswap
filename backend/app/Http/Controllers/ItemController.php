<?php

namespace App\Http\Controllers;

use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Rules\NoForbiddenWords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    /** Katalog: publik. Pengunjung hanya mendapat data ringkas (lihat ItemResource). */
    public function index(Request $request)
    {
        $viewer = $request->user('sanctum');
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = Item::query()->active()->withCycleReports()->with(['images', 'category']);

        if ($request->filled('q')) {
            $term = '%' . trim((string) $request->query('q')) . '%';
            $query->where(fn ($q) => $q->where('title', $like, $term)->orWhere('description', $like, $term));
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }
        if ($request->filled('prodi')) {
            $query->where('prodi', $like, '%' . trim((string) $request->query('prodi')) . '%');
        }

        $sort = 'newest';

        // Filter harga/kondisi/nego hanya untuk pengguna login (pengunjung tidak boleh melihat harga).
        if ($viewer) {
            if ($request->filled('min_price')) {
                $query->where('price', '>=', (int) $request->query('min_price'));
            }
            if ($request->filled('max_price')) {
                $query->where('price', '<=', (int) $request->query('max_price'));
            }
            if ($request->filled('condition') && array_key_exists($request->query('condition'), Item::CONDITIONS)) {
                $query->where('condition', $request->query('condition'));
            }
            if ($request->filled('negotiable')) {
                $query->where('negotiable', $request->boolean('negotiable'));
            }
            $query->with([
                'codPoint',
                'user' => fn ($q) => $q->withCount('reportsReceived'),
                'wishlists' => fn ($q) => $q->where('user_id', $viewer->id),
            ]);
            $sort = (string) $request->query('sort', 'newest');
        }

        match ($sort) {
            'price_asc'  => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            default      => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        return ItemResource::collection($query->paginate(12)->withQueryString());
    }

    /** Detail: wajib login. */
    public function show(Request $request, int $id)
    {
        $user = $request->user();

        $item = Item::withCycleReports()
            ->with([
                'images', 'category', 'codPoint',
                'user' => fn ($q) => $q->withCount('reportsReceived'),
                'wishlists' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->findOrFail($id);

        // Barang kedaluwarsa hanya boleh dilihat pemiliknya.
        abort_if($item->isExpired() && $item->user_id !== $user->id, 404);

        return new ItemResource($item);
    }

    /** Barang milik saya (termasuk yang sudah kedaluwarsa). */
    public function mine(Request $request)
    {
        $items = Item::where('user_id', $request->user()->id)
            ->withCycleReports()
            ->with(['images', 'category', 'codPoint'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get();

        return ItemResource::collection($items);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules(true));
        $user = $request->user();

        $item = DB::transaction(function () use ($request, $data, $user) {
            $item = Item::create([
                'user_id'      => $user->id,
                'category_id'  => $data['category_id'],
                'cod_point_id' => $data['cod_point_id'],
                'title'        => $data['title'],
                'description'  => $data['description'],
                'price'        => $data['price'],
                'negotiable'   => $data['negotiable'],
                'condition'    => $data['condition'],
                'completeness' => $data['completeness'],
                'prodi'        => $data['prodi'] ?? null,
                'status'       => 'available',
                'listed_at'    => now(),
                'expires_at'   => now()->addDays((int) config('campus.listing_days')),
            ]);

            foreach ($request->file('images', []) as $file) {
                $item->images()->create(['path' => $file->store('items', 'public')]);
            }

            return $item;
        });

        return (new ItemResource($this->loadFull($item->id, $user->id)))
            ->response()->setStatusCode(201);
    }

    /**
     * Ubah postingan. Karena PHP tidak membaca multipart pada PUT, kirim POST dengan field _method=PUT
     * bila ada unggahan foto.
     */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        $item = Item::findOrFail($id);
        $this->authorizeOwner($item, $user->id);

        $data = $request->validate($this->rules(false) + [
            'remove_image_ids'   => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
        ]);

        $remove = collect($request->input('remove_image_ids', []))->map(fn ($v) => (int) $v)->all();
        $newFiles = $request->file('images', []);
        $remaining = $item->images()->whereNotIn('id', $remove)->count();
        $total = $remaining + count($newFiles);

        if ($total < 1 || $total > (int) config('campus.max_images')) {
            throw ValidationException::withMessages([
                'images' => ['Jumlah foto harus 1 sampai ' . config('campus.max_images') . '.'],
            ]);
        }

        DB::transaction(function () use ($item, $data, $remove, $newFiles) {
            $item->fill(collect($data)->only([
                'category_id', 'cod_point_id', 'title', 'description', 'price',
                'negotiable', 'condition', 'completeness', 'prodi',
            ])->all())->save();

            foreach ($item->images()->whereIn('id', $remove)->get() as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }
            foreach ($newFiles as $file) {
                $item->images()->create(['path' => $file->store('items', 'public')]);
            }
        });

        return new ItemResource($this->loadFull($item->id, $user->id));
    }

    /** Ubah status: available <-> reserved. */
    public function setStatus(Request $request, int $id)
    {
        $user = $request->user();
        $item = Item::findOrFail($id);
        $this->authorizeOwner($item, $user->id);

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Item::STATUSES))]]);
        $item->update(['status' => $data['status']]);

        return new ItemResource($this->loadFull($item->id, $user->id));
    }

    /**
     * Perpanjang masa tayang 30 hari dari sekarang.
     * - Masih aktif  : siklus laporan TIDAK direset (laporan tetap berlaku).
     * - Sudah habis  : siklus baru dimulai (tanda bahaya postingan ikut reset).
     * Jumlah laporan di profil penjual tidak pernah direset.
     */
    public function extend(Request $request, int $id)
    {
        $user = $request->user();
        $item = Item::findOrFail($id);
        $this->authorizeOwner($item, $user->id);

        $attrs = ['expires_at' => now()->addDays((int) config('campus.listing_days'))];
        if ($item->isExpired()) {
            $attrs['listed_at'] = now();
        }
        $item->update($attrs);

        return new ItemResource($this->loadFull($item->id, $user->id));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $item = Item::findOrFail($id);
        $this->authorizeOwner($item, $request->user()->id);
        $item->delete(); // soft delete: wishlist akan menandainya "tidak tersedia"

        return response()->json(['message' => 'Postingan dihapus.']);
    }

    // ------------------------------------------------------------------ helpers

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'title'        => [$req, 'string', 'max:100', new NoForbiddenWords],
            'category_id'  => [$req, 'integer', 'exists:categories,id'],
            'description'  => [$req, 'string', 'max:1000', new NoForbiddenWords],
            'price'        => [$req, 'integer', 'min:0', 'max:1000000000'],
            'negotiable'   => [$req, 'boolean'],
            'condition'    => [$req, Rule::in(array_keys(Item::CONDITIONS))],
            'completeness' => [$req, 'string', 'max:255'],
            'prodi'        => ['nullable', 'string', 'max:100'],
            'cod_point_id' => [$req, 'integer', 'exists:cod_points,id'],
            'images'       => $creating
                ? ['required', 'array', 'min:1', 'max:' . config('campus.max_images')]
                : ['nullable', 'array', 'max:' . config('campus.max_images')],
            'images.*'     => ['image', 'max:2048'],
        ];
    }

    private function authorizeOwner(Item $item, int $userId): void
    {
        abort_if($item->user_id !== $userId, 403, 'Ini bukan postingan Anda.');
    }

    private function loadFull(int $id, int $viewerId): Item
    {
        return Item::withCycleReports()
            ->with([
                'images', 'category', 'codPoint',
                'user' => fn ($q) => $q->withCount('reportsReceived'),
                'wishlists' => fn ($q) => $q->where('user_id', $viewerId),
            ])
            ->findOrFail($id);
    }
}
