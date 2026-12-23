<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuthorController;
use App\Http\Controllers\Api\BookAiController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BorrowingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ChildProfileController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Middleware\CheckRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// use Illuminate\Support\Facades\Artisan;

// عامة (بدون تسجيل دخول)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/authors', [AuthorController::class, 'index']);
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/bestsellers', [BookController::class, 'bestsellers']);
Route::get('/books/{book}', [BookController::class, 'show']);

// تتطلب تسجيل دخول
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profile', [UserController::class, 'updateProfile']);

    // المفضلة والمراجعات والأطفال والشراء والاستعارة (للأعضاء فقط)
    Route::middleware(CheckRole::class . ':member,user')->group(function () {
        Route::get('/wishlist', [WishlistController::class, 'index']);
        Route::post('/wishlist/{book}', [WishlistController::class, 'toggle']);
        Route::post('/books/{book}/reviews', [ReviewController::class, 'store']);
        Route::apiResource('children', ChildProfileController::class)->except('show');
        Route::post('/children/{child}/verify-pin', [ChildProfileController::class, 'verifyPin']);

        Route::get('/borrowings', [BorrowingController::class, 'index']);
        Route::post('/borrowings', [BorrowingController::class, 'store']);
        Route::post('/borrowings/{borrowing}/return', [BorrowingController::class, 'giveBack']);
        Route::get('/orders', [OrderController::class, 'index']);
        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
    });

    // إدارة الكتب والمحتوى والطلبات (أمين المكتبة + المدير)
    Route::middleware(CheckRole::class . ':librarian,manager,admin')->group(function () {
        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);
        Route::middleware(['auth:sanctum', 'role:librarian,manager,admin'])->post(
            '/books/generate-description',
            [BookAiController::class, 'describeFromCover']
        );
        Route::prefix('admin')->group(function () {
            Route::get('/books', [BookController::class, 'manage']);
            Route::apiResource('books', BookController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('authors', AuthorController::class)->only(['store', 'update', 'destroy']);
            Route::get('/reviews', [ReviewController::class, 'index']);
            Route::patch('/reviews/{review}/toggle', [ReviewController::class, 'toggle']);
            Route::get('/orders', [OrderController::class, 'all']);
            Route::patch('/orders/{order}', [OrderController::class, 'updateStatus']);
            Route::get('/stats', [UserController::class, 'stats']);
        });
    });

    // إدارة المستخدمين والأدوار (المدير فقط)
    Route::prefix('admin')
        ->middleware(CheckRole::class . ':manager,admin')
        ->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
        });
    // مسار توليد الوصف بالذكاء الاصطناعي (متاح للمديرين بدون تعارض الميدلوير)
   Route::middleware('auth:sanctum')->group(function () {
    Route::post('/books/generate-description', [BookAiController::class, 'describeFromCover']);
    Route::apiResource('books', BookController::class)->only(['store', 'update', 'destroy']);
    Route::get('/admin/books', [BookController::class, 'manage']);
    Route::get('/admin/stats', [UserController::class, 'stats']);
       Route::get('/run-seed', function () {
    Artisan::call('db:seed', ['--force' => true]);
    return 'تم ملء قاعدة البيانات بالكتب والمستخدمين بنجاح! 🎉';
});
    Route::get('/admin/users', [UserController::class, 'index']);
    Route::post('/profile/update', [UserController::class, 'updateProfile']);
});
});



use Illuminate\Support\Facades\Artisan;

// رابط سحري لإنشاء الجداول وزرع كافة الكتب والمستخدمين بنقرة واحدة
Route::get('/seed-db', function () {
    try {
        Artisan::call('migrate:fresh', [
            '--force' => true,
            '--seed' => true,
        ]);
        return response()->json([
            'status' => 'success',
            'message' => 'تم إنشاء الجداول وزرع كافة الكتب والبيانات بنجاح! 🎉',
            'output' => Artisan::output(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});
