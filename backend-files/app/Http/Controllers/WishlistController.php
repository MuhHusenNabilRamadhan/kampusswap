<?php

namespace App\Http\Controllers;

use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    /** Daftar wishlist. Barang kedaluwarsa/dihapus tetap muncul dengan available=false. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $rows = Wishlist::where('user_id', $user->id)
            ->with(['item' => fn ($q) => $q->withTrashed()
                ->withCycleReports()
                ->with([
                    'images', 'category', 'codPoint',
                    'user' => fn ($u) => $u->withCount('reportsReceived'),
                    'wishlists' => fn ($w) => $w->where('user_id', $user->id),
                ])])
            ->orderByDesc('id')
            ->get();

        $data = $rows->map(function (Wishlist $w) use ($request) {
            $item = $w->item;
            $available = $item && !$item->trashed() && !$item->isExpired();

            return [
                'id'        => $w->id,
                'item_id'   => $w->item_id,
                'available' => $available,
                'item'      => $item ? (new ItemResource($item))->resolve($request) : null,
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['item_id' => ['required', 'integer']]);
        $item = Item::active()->findOrFail($data['item_id']);

        Wishlist::firstOrCreate(['user_id' => $request->user()->id, 'item_id' => $item->id]);

        return response()->json(['message' => 'Ditambahkan ke wishlist.'], 201);
    }

    public function destroy(Request $request, int $itemId): JsonResponse
    {
        Wishlist::where('user_id', $request->user()->id)->where('item_id', $itemId)->delete();

        return response()->json(['message' => 'Dihapus dari wishlist.']);
    }
}
