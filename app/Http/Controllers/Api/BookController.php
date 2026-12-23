<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    // الـ Pagination الحقيقي للكتب في الكتالوج
    public function index(Request $request)
    {
        // إذا كانت قاعدة البيانات فارغة تماماً، نقوم بتشغيل الـ Seeder فوراً وتلقائياً!
        if (Book::count() === 0) {
            \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        }

        return $this->filtered(Book::visible(), $request);
    }

    // جدول الكتب للمدير
    public function manage(Request $request)
    {
        return $this->filtered(Book::query(), $request);
    }

    private function filtered($query, Request $request)
    {
        if ($request->boolean('kids')) {
            $query->kidsOnly();
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhereHas('author', fn ($a) => $a->where('name', 'like', "%{$search}%"));
            });
        }

        $query->when($request->category_id, function ($q, $cat) {
            if ($cat !== 'all' && !empty($cat)) {
                $q->where('category_id', $cat)->orWhereHas('category', fn($c) => $c->where('slug', $cat));
            }
        });

        // 8 كتب لكل صفحة افتراضياً من قاعدة البيانات
        $perPage = $request->integer('per_page', 8);
        return response()->json($query->with(['category', 'author'])->latest()->paginate($perPage));
    }

    public function bestsellers()
    {
        return Book::bestsellers()->with(['category', 'author'])->limit(8)->get();
    }

    public function show(Book $book)
    {
        abort_if($book->hidden, 404);
        return response()->json($book->load(['category', 'author']));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'         => 'required|string|max:255',
            'price'         => 'required|numeric|min:0',
            'category_name' => 'nullable|string|max:100',
            'author_name'   => 'nullable|string|max:150',
            'stock'         => 'nullable|integer|min:0',
            'summary'       => 'nullable|string',
            'cover_file'    => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('cover_file')) {
            $path = $request->file('cover_file')->store('covers', 'public');
            $data['cover'] = asset('storage/' . $path);
        }

        $category = Category::where('name', $data['category_name'] ?? '')
            ->orWhere('slug', $data['category_name'] ?? '')
            ->first();
        $data['category_id'] = $category ? $category->id : 1;

        $author = Author::firstOrCreate(['name' => $data['author_name'] ?: 'مؤلف معتمد']);
        $data['author_id'] = $author->id;

        unset($data['category_name'], $data['author_name'], $data['cover_file']);

        $book = Book::create($data);
        return response()->json($book->load(['category', 'author']), 201);
    }

    public function update(Request $request, Book $book)
    {
        $data = $request->validate([
            'title'         => 'sometimes|required|string|max:255',
            'price'         => 'sometimes|required|numeric|min:0',
            'category_name' => 'nullable|string|max:100',
            'author_name'   => 'nullable|string|max:150',
            'stock'         => 'nullable|integer|min:0',
            'summary'       => 'nullable|string',
        ]);

        if (!empty($data['category_name'])) {
            $category = Category::where('name', $data['category_name'])->first();
            if ($category) $data['category_id'] = $category->id;
        }

        if (!empty($data['author_name'])) {
            $author = Author::firstOrCreate(['name' => $data['author_name']]);
            $data['author_id'] = $author->id;
        }

        unset($data['category_name'], $data['author_name']);

        $book->update($data);
        return response()->json($book->fresh(['category', 'author']));
    }

    public function destroy(Book $book)
    {
        // حذف الارتباطات السابقة للكتاب القديم ليتم حذفه بنجاح
        $book->borrowings()->delete();
        $book->orderItems()->delete();
        $book->reviews()->delete();
        $book->delete();

        return response()->json(['message' => 'تم حذف الكتاب نهائياً من المكتبة']);
    }
}
