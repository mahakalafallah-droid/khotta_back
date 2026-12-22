<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $reviews = Review::query()
            ->with(['user:id,name,avatar', 'book:id,title'])
            ->latest()
            ->paginate(20);

        return response()->json($reviews);
    }

    public function store(Request $request, Book $book): JsonResponse
    {
        abort_if($book->hidden, 404, 'الكتاب غير متاح');

        $validated = $request->validate([
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = Review::create([
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
            'rating'  => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'hidden'  => false,
        ]);

        return response()->json($review->load('user:id,name,avatar'), 201);
    }

    public function toggle(Review $review): JsonResponse
    {
        $review->update([
            'hidden' => ! $review->hidden,
        ]);

        return response()->json($review->fresh());
    }
}