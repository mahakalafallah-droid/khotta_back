<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Author::query()->withCount('books')->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'bio'    => ['nullable', 'string'],
            'avatar' => ['nullable', 'string', 'max:255'],
        ]);

        $author = Author::create($validated);

        return response()->json($author, 201);
    }

    public function update(Request $request, Author $author): JsonResponse
    {
        $validated = $request->validate([
            'name'   => ['sometimes', 'required', 'string', 'max:255'],
            'bio'    => ['nullable', 'string'],
            'avatar' => ['nullable', 'string', 'max:255'],
        ]);

        $author->update($validated);

        return response()->json($author->fresh());
    }

    public function destroy(Author $author): JsonResponse
    {
        $author->delete();

        return response()->json(['message' => 'تم حذف المؤلف']);
    }
}