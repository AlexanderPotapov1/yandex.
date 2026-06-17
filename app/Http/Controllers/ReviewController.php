<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $organization = Organization::query()
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $perPage = min(50, max(1, (int) $request->integer('per_page', 50)));

        $paginator = $organization->reviews()
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'data' => collect($paginator->items())->map(static function ($review): array {
                return [
                    'id' => $review->id,
                    'author' => $review->author,
                    'reviewed_at' => optional($review->reviewed_at)->format('Y-m-d'),
                    'text' => $review->text,
                    'rating' => $review->rating,
                ];
            })->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
