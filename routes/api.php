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

// ==========================================
// المسارات العامة (متاحة للجميع بدون تسجيل دخول)
// ==========================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login');

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/authors', [AuthorController::class, 'index']);
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/bestsellers', [BookController::class, 'bestsellers']);
Route::get('/books/{book}', [BookController::class, 'show']);

// مسار زرع قاعدة البيانات بضغطة زر واحدة
Route::get('/seed-db', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh', [
            '--force' => true,
            '--seed'  => true,
        ]);
        return response()->json([
            'status'  => 'success',
            'message' => 'تم إنشاء الجداول وزرع كافة الكتب والبيانات بنجاح! 🎉',
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});

// ==========================================
// المسارات المحمية (تتطلب تسجيل دخول auth:sanctum)
// ==========================================
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn(Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::put('/profile', [UserController::class, 'updateProfile']);
    Route::post('/profile/update', [UserController::class, 'updateProfile']);

    // للأعضاء (المفضلة، المراجعات، الاستعارة، الطلبات)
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

    // للمدير وأمين المكتبة
    Route::middleware(CheckRole::class . ':librarian,manager,admin')->group(function () {
        Route::post('/books', [BookController::class, 'store']);
        // Route::put('/books/{book}', [BookController::class, 'update']);
        Route::match(['put', 'post'], '/books/{book}', [BookController::class, 'update']);
        Route::post('/profile/update', [UserController::class, 'updateProfile']);
        Route::delete('/books/{book}', [BookController::class, 'destroy']);
        Route::post('/books/generate-description', [BookAiController::class, 'describeFromCover']);

        Route::prefix('admin')->group(function () {
            Route::get('/books', [BookController::class, 'manage']);
            Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
            Route::apiResource('authors', AuthorController::class)->only(['store', 'update', 'destroy']);
            Route::get('/reviews', [ReviewController::class, 'index']);
            Route::patch('/reviews/{review}/toggle', [ReviewController::class, 'toggle']);
            Route::get('/orders', [OrderController::class, 'all']);
            Route::patch('/orders/{order}', [OrderController::class, 'updateStatus']);
            Route::get('/stats', [UserController::class, 'stats']);
        });
    });

    // إدارة المستخدمين (المدير فقط)
    Route::prefix('admin')
        ->middleware(CheckRole::class . ':manager,admin')
        ->group(function () {
            Route::get('/users', [UserController::class, 'index']);
            Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
        });
});
