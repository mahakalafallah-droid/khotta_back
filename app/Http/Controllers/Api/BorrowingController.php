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
            abort_if($book->stock < 1, 422, 'الكتاب غير متوفر حالياً في المخزن');

            // 1. الشرط الأول: منع القارئ من استعارة أكثر من كتاب واحد في نفس الوقت
            $userActiveBorrowingsCount = Borrowing::query()
                ->where('user_id', $request->user()->id)
                ->where('status', 'active')
                ->count();

            abort_if(
                $userActiveBorrowingsCount >= 1, 
                422, 
                'لا يحق لك استعارة أكثر من كتاب واحد في الوقت ذاته. يرجى إرجاع كتابك المستعار حالياً لتتمكن من استعارة كتاب جديد.'
            );

            // 2. الشرط الثاني: فحص إذا كان هناك 3 أشخاص مستعيرين لنفس هذا الكتاب حالياً
            $currentActiveBorrowersForThisBook = Borrowing::query()
                ->where('book_id', $book->id)
                ->where('status', 'active')
                ->count();

            abort_if(
                $currentActiveBorrowersForThisBook >= 3, 
                422, 
                'عذراً، استنفد هذا الكتاب الحد الأقصى للإعارة المتزامنة (3 من أصل 3 نسخ مستعارة حالياً). يمكنك شراؤه أو الانتظار حتى يُرجعه أحد القراء.'
            );

            // خصم نسخة من المخزون
            $book->decrement('stock');

            // إنشاء سجل الاستعارة لمدة 14 يوماً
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