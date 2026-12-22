<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BorrowingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $borrowings = Borrowing::query()
            ->where('user_id', $request->user()->id)
            ->with('book')
            ->latest()
            ->paginate(15);

        return response()->json($borrowings);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id'  => ['required', 'exists:books,id'],
            'due_date' => ['nullable', 'date', 'after:today'],
        ]);

        $borrowing = DB::transaction(function () use ($request, $validated) {
            $book = Book::lockForUpdate()->findOrFail($validated['book_id']);

            abort_if($book->hidden, 404, 'الكتاب غير متاح');
            abort_if($book->stock < 1, 422, 'الكتاب غير متوفر حالياً للاستعارة');

            // هنا مكان منع الاستعارة المكررة النشطة
            $alreadyBorrowed = Borrowing::query()
                ->where('user_id', $request->user()->id)
                ->where('book_id', $book->id)
                ->where('status', 'active')
                ->exists();

            abort_if($alreadyBorrowed, 422, 'لديك استعارة فعالة لهذا الكتاب بالفعل');

            $book->decrement('stock');

            return Borrowing::create([
                'user_id'     => $request->user()->id,
                'book_id'     => $book->id,
                'borrowed_at' => now()->toDateString(),
                'due_date'    => $validated['due_date'] ?? now()->addDays(14)->toDateString(),
                'returned_at' => null,
                'status'      => 'active',
            ]);
        });

        return response()->json($borrowing->load('book'), 201);
    }

    public function giveBack(Request $request, Borrowing $borrowing): JsonResponse
    {
        abort_if($borrowing->user_id !== $request->user()->id && ! $request->user()->isAdmin(), 403);

        DB::transaction(function () use ($borrowing) {
            if ($borrowing->status !== 'returned') {
                $borrowing->update([
                    'returned_at' => now()->toDateString(),
                    'status'      => 'returned',
                ]);

                $borrowing->book?->increment('stock');
            }
        });

        return response()->json($borrowing->fresh('book'));
    }
}