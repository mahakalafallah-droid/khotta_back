<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        if (Book::count() === 0) {
            \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        }

        return $this->filtered(Book::visible(), $request);
    }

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

        $cat = $request->query('category_id') 
            ?? $request->query('category') 
            ?? $request->query('category_slug') 
            ?? $request->query('cat');

        if (!empty($cat) && $cat !== 'all') {
            if ($cat === 'kids') {
                $query->where(function ($q) {
                    $q->where('is_kids', true)
                      ->orWhereHas('category', fn($c) => $c->where('slug', 'kids'))
                      ->orWhere('age_group', 'like', '%الصغار%');
                });
            } else {
                $query->where(function ($q) use ($cat) {
                    if (is_numeric($cat)) {
                        $q->where('category_id', (int) $cat);
                    } else {
                        $q->whereHas('category', function ($sub) use ($cat) {
                            $sub->where('slug', $cat)
                                ->orWhere('name', $cat);
                        });
                    }
                });
            }
        }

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
            'category_id'   => 'nullable|integer|exists:categories,id',
            'category_name' => 'nullable|string|max:100',
            'author_name'   => 'nullable|string|max:150',
            'stock'         => 'nullable|integer|min:0',
            'summary'       => 'nullable|string',
            'cover'         => 'nullable',
            'cover_file'    => 'nullable',
        ]);

        // دعم استقبال الملف سواء أُرسل باسم cover_file أو cover
        $file = $request->file('cover_file') ?? $request->file('cover');
        if ($file && $file->isValid()) {
            $data['cover'] = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        } elseif (is_string($request->input('cover')) && !empty($request->input('cover'))) {
            $data['cover'] = $request->input('cover');
        }

        if (empty($data['category_id'])) {
            $category = Category::where('name', $data['category_name'] ?? '')
                ->orWhere('slug', $data['category_name'] ?? '')
                ->first();
            $data['category_id'] = $category ? $category->id : 1;
        }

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
            'category_id'   => 'nullable|integer|exists:categories,id',
            'category_name' => 'nullable|string|max:100',
            'author_name'   => 'nullable|string|max:150',
            'stock'         => 'nullable|integer|min:0',
            'summary'       => 'nullable|string',
            'cover'         => 'nullable',
            'cover_file'    => 'nullable',
        ]);

        // فحص وتحديث صورة الغلاف من الملف المرفوع وتحويلها لقاعدة البيانات
        $file = $request->file('cover_file') ?? $request->file('cover');
        if ($file && $file->isValid()) {
            $data['cover'] = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
        } elseif (is_string($request->input('cover')) && !empty($request->input('cover'))) {
            $data['cover'] = $request->input('cover');
        }

        if (!empty($data['category_id'])) {
            // المعرف جاهز
        } elseif (!empty($data['category_name'])) {
            $category = Category::where('name', $data['category_name'])
                ->orWhere('slug', $data['category_name'])
                ->first();
            if ($category) $data['category_id'] = $category->id;
        }

        if (!empty($data['author_name'])) {
            $author = Author::firstOrCreate(['name' => $data['author_name']]);
            $data['author_id'] = $author->id;
        }

        unset($data['category_name'], $data['author_name'], $data['cover_file']);

        $book->update($data);
        return response()->json($book->fresh(['category', 'author']));
    }

    public function destroy(Book $book)
    {
        $book->borrowings()->delete();
        $book->orderItems()->delete();
        $book->reviews()->delete();
        $book->delete();

        return response()->json(['message' => 'تم حذف الكتاب نهائياً من المكتبة']);
    }
}