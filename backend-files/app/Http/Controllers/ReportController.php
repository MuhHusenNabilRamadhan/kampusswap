<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function store(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $item = Item::active()->findOrFail($id);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Report::TYPES))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if ($item->user_id === $user->id) {
            throw ValidationException::withMessages(['type' => ['Anda tidak dapat melaporkan postingan sendiri.']]);
        }

        // Satu akun hanya boleh melapor sekali per postingan pada siklus tayang yang sama.
        $already = Report::where('item_id', $item->id)
            ->where('reporter_id', $user->id)
            ->where('created_at', '>=', $item->listed_at)
            ->exists();

        if ($already) {
            throw ValidationException::withMessages(['type' => ['Anda sudah melaporkan postingan ini.']]);
        }

        Report::create([
            'item_id'     => $item->id,
            'reporter_id' => $user->id,
            'seller_id'   => $item->user_id,
            'type'        => $data['type'],
            'note'        => $data['note'] ?? null,
        ]);

        $count = Report::where('item_id', $item->id)->where('created_at', '>=', $item->listed_at)->count();

        return response()->json([
            'message' => 'Laporan diterima. Terima kasih sudah menjaga komunitas.',
            'warning' => $count >= (int) config('campus.report_threshold'),
        ], 201);
    }
}
