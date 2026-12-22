<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Wishlist::query()
            ->where('user_id', $request->user()->id)
            ->with(['book.category', 'book.author'])
            ->latest()
            ->get();

        return response()->json($items);
    }

    public function toggle(Request $request, Book $book): JsonResponse
    {
        $userId = $request->user()->id;

        $existing = Wishlist::query()
            ->where('user_id', $userId)
            ->where('book_id', $book->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json([
                'wishlisted' => false,
                'message'    => 'تمت إزالة الكتاب من المفضلة',
            ]);
        }

        Wishlist::create([
            'user_id' => $userId,
            'book_id' => $book->id,
        ]);

        return response()->json([
            'wishlisted' => true,
            'message'    => 'تمت إضافة الكتاب إلى المفضلة',
        ], 201);
    }
}