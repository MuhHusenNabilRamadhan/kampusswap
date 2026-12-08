<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CodPoint;
use App\Models\Item;
use App\Models\Report;
use Illuminate\Http\JsonResponse;

/** Data referensi untuk dropdown dan petunjuk format email di frontend. */
class MetaController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $domain = config('campus.email_domain');

        return response()->json([
            'categories' => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'cod_points' => CodPoint::orderBy('name')->get(['id', 'name']),
            'conditions' => collect(Item::CONDITIONS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'statuses'   => collect(Item::STATUSES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'report_types' => collect(Report::TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'email_format' => [
                'domain'    => $domain,
                'example'   => "muh.husen.ft24@{$domain}",
                'faculties' => collect(config('campus.faculties'))
                    ->map(fn ($name, $code) => ['code' => $code, 'name' => $name])->values(),
            ],
            'report_threshold' => (int) config('campus.report_threshold'),
            'listing_days'     => (int) config('campus.listing_days'),
            'max_images'       => (int) config('campus.max_images'),
        ]);
    }
}
