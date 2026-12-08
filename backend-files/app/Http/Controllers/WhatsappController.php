<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Nomor WhatsApp penjual tidak pernah ditampilkan sebagai teks. Endpoint ini (wajib login,
 * dibatasi rate limit) hanya mengembalikan link wa.me berisi pesan otomatis.
 */
class WhatsappController extends Controller
{
    public function link(Request $request, int $id): JsonResponse
    {
        $item = Item::active()->with('user')->findOrFail($id);

        if ($item->user_id === $request->user()->id) {
            throw ValidationException::withMessages(['item' => ['Ini postingan Anda sendiri.']]);
        }

        $phone = Phone::normalize((string) $item->user->whatsapp);
        $link = rtrim((string) config('campus.frontend_url'), '/') . '/items/' . $item->id;
        $text = "Halo, saya tertarik dengan \"{$item->title}\" di KampusSwap. {$link}";

        return response()->json(['url' => 'https://wa.me/' . $phone . '?text=' . rawurlencode($text)]);
    }
}
