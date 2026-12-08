<?php

namespace App\Http\Controllers;

use App\Models\ChatbotRule;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Chatbot berbasis aturan (keyword). Jawaban HANYA berasal dari data postingan penjual,
 * tidak pernah menebak. Jika tidak ada keyword yang cocok -> fallback ke penjual (WhatsApp).
 */
class ChatbotController extends Controller
{
    public function ask(Request $request, int $id): JsonResponse
    {
        $request->validate(['message' => ['required', 'string', 'max:300']]);

        $item = Item::active()->with(['category', 'codPoint'])->findOrFail($id);
        $message = mb_strtolower((string) $request->input('message'));

        $rule = ChatbotRule::orderBy('priority')->orderBy('id')->get()->first(
            fn (ChatbotRule $r) => collect($r->keywords)->contains(
                fn ($kw) => $kw !== '' && str_contains($message, mb_strtolower((string) $kw))
            )
        );

        if (!$rule) {
            return response()->json([
                'answer'   => 'Maaf, pertanyaan ini belum bisa saya jawab. Silakan tanyakan langsung ke penjual lewat tombol WhatsApp.',
                'matched'  => false,
                'fallback' => true,
            ]);
        }

        return response()->json([
            'answer'   => $this->fill($rule->template, $item),
            'matched'  => true,
            'fallback' => false,
        ]);
    }

    private function fill(string $template, Item $item): string
    {
        return strtr($template, [
            '{title}'      => $item->title,
            '{price}'      => 'Rp ' . number_format($item->price, 0, ',', '.'),
            '{negotiable}' => $item->negotiable ? 'bisa nego' : 'harga pas',
            '{status}'     => Item::STATUSES[$item->status] ?? $item->status,
            '{condition}'  => Item::CONDITIONS[$item->condition] ?? $item->condition,
            '{completeness}' => $item->completeness,
            '{cod_point}'  => $item->codPoint?->name ?? '-',
            '{prodi}'      => $item->prodi ?: 'tidak dikaitkan dengan prodi tertentu',
            '{category}'   => $item->category?->name ?? '-',
            '{expires}'    => $item->expires_at->format('d/m/Y'),
        ]);
    }
}
