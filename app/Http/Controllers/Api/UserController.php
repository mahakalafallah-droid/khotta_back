<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    // عرض المستخدمين مع الترقيم (Pagination)
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 8);
        return response()->json(User::query()->latest()->paginate($perPage));
    }

    // تعديل دور المستخدم (حل الخطأ الظاهر لديك)
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role'       => ['required', 'string', Rule::in(['admin', 'manager', 'librarian', 'member'])],
            'role_title' => ['nullable', 'string', 'max:100'],
        ]);

        $roleTitles = [
            'admin'     => 'مدير النظام 👑',
            'manager'   => 'المدير 📊',
            'librarian' => 'أمين المكتبة ✍️',
            'member'    => 'قارئ / عضو 📖'
        ];

        $user->update([
            'role'       => $validated['role'],
            'role_title' => $roleTitles[$validated['role']] ?? 'عضو'
        ]);

        return response()->json([
            'message' => "تم تحديث دور {$user->name} بنجاح إلى: {$user->role}",
            'user'    => $user->fresh(),
        ]);
    }

    // تعطيل / حذف حساب المستخدم
    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->id === $request->user()->id || $user->role === 'admin', 403, 'لا يمكن حذف حساب مدير النظام');

        $user->delete();
        return response()->json(['message' => 'تم حذف حساب المستخدم بنجاح']);
    }

    // إحصائيات الداش بورد
    public function stats(): JsonResponse
    {
        $totalBooks = Book::where('hidden', false)->count();
        $totalOrders = Order::count();
        $totalRevenue = Order::where('status', 'completed')->sum('total_amount');
        $activeBorrowings = Borrowing::where('status', 'active')->count();
        $totalUsers = User::count();

        $booksDetails = Book::with(['category', 'author'])
            ->where('hidden', false)
            ->latest()
            ->get();

        $categoriesStats = Category::withCount(['books' => fn($q) => $q->where('hidden', false)])
            ->get()
            ->map(function ($cat) use ($totalBooks) {
                return [
                    'name'       => $cat->name,
                    'count'      => $cat->books_count,
                    'percentage' => $totalBooks > 0 ? round(($cat->books_count / $totalBooks) * 100, 1) : 0
                ];
            });

        $recentOrders = Order::with(['user:id,name', 'items.book:id,title,price'])
            ->latest()
            ->limit(10)
            ->get();

        $recentBorrowings = Borrowing::with(['user:id,name', 'book:id,title'])
            ->where('status', 'active')
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'total_books'        => $totalBooks,
            'total_orders'       => $totalOrders,
            'total_revenue'      => $totalRevenue,
            'active_borrowings'  => $activeBorrowings,
            'total_users'        => $totalUsers,
            'books_details'      => $booksDetails,
            'categories_stats'   => $categoriesStats,
            'recent_orders'      => $recentOrders,
            'recent_borrowings'  => $recentBorrowings
        ]);
    }

    // تحديث الملف الشخصي وتغيير كلمة المرور
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name'         => 'sometimes|string|max:100',
            'avatar'       => 'nullable',
            'avatar_file'  => 'nullable',
            'old_password' => 'nullable|string',
            'password'     => 'nullable|min:8|confirmed',
            'add_balance'  => 'nullable|numeric|min:1',
        ]);

        if (!empty($validated['add_balance'])) {
            $user->increment('balance', $validated['add_balance']);
        }

        // قراءة الملف سواء أُرسل باسم avatar_file أو avatar
        $file = $request->file('avatar_file') ?? $request->file('avatar');
        if ($file && $file->isValid()) {
            $user->avatar = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        } elseif (is_string($request->input('avatar')) && !empty($request->input('avatar'))) {
            $user->avatar = $request->input('avatar');
        }

        if (!empty($validated['password'])) {
            if (!Hash::check($validated['old_password'] ?? '', $user->password)) {
                return response()->json(['message' => 'كلمة المرور الحالية غير صحيحة'], 422);
            }
            $user->password = Hash::make($validated['password']);
        }

        if (!empty($validated['name'])) {
            $user->name = $validated['name'];
        }

        $user->save();

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح ✨',
            'user'    => $user->fresh()
        ]);
    }
}