<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with('items.book')
            ->latest()
            ->paginate(15);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_if($order->user_id !== $request->user()->id && ! $request->user()->isAdmin(), 403);

        return response()->json($order->load('items.book'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items'            => ['required', 'array', 'min:1'],
            'items.*.book_id'  => ['required', 'exists:books,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $user = $request->user();
            $totalAmount = 0;
            $itemsToProcess = [];

            // 1. حساب الإجمالي والتأكد من توفر المخزون
            foreach ($validated['items'] as $item) {
                $book = Book::lockForUpdate()->findOrFail($item['book_id']);

                abort_if($book->hidden, 422, "الكتاب غير متاح: {$book->title}");
                abort_if($book->stock < $item['quantity'], 422, "الكمية المطلوبة غير متوفرة للكتاب: {$book->title}");

                $price = (float) $book->price;
                $lineTotal = $price * $item['quantity'];
                $totalAmount += $lineTotal;

                $itemsToProcess[] = [
                    'book'     => $book,
                    'price'    => $price,
                    'quantity' => $item['quantity'],
                ];
            }

            // 2. فحص الرصيد: منع الشراء إذا كان الرصيد غير كافٍ
            if ((float) $user->balance < $totalAmount) {
                return response()->json([
                    'message' => "رصيدك الحالي ({$user->balance} ر.س) لا يكفي لإتمام الطلب بقيمة ({$totalAmount} ر.س)!"
                ], 422);
            }

            // 3. خصم الرصيد من جدول المستخدمين
            $user->decrement('balance', $totalAmount);

            // 4. إنشاء الطلب
            $order = Order::create([
                'order_number' => 'ORD-' . strtoupper(Str::random(8)),
                'user_id'      => $user->id,
                'total_amount' => $totalAmount,
                'status'       => 'completed',
            ]);

            // 5. خصم المخزون وإنشاء عناصر الطلب
            foreach ($itemsToProcess as $entry) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'book_id'  => $entry['book']->id,
                    'price'    => $entry['price'],
                    'quantity' => $entry['quantity'],
                ]);

                $entry['book']->decrement('stock', $entry['quantity']);
            }

            return response()->json([
                'message'     => 'تم إتمام الشراء بنجاح',
                'order'       => $order->fresh('items.book'),
                'new_balance' => $user->fresh()->balance
            ], 201);
        });
    }

    public function all(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        return response()->json(Order::query()->with(['user', 'items.book'])->latest()->paginate(20));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['pending', 'processing', 'completed', 'cancelled'])],
        ]);

        $order->update(['status' => $validated['status']]);

        return response()->json($order->fresh('items.book'));
    }
}