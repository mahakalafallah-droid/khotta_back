<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ChildProfileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $children = ChildProfile::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json($children);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'age'        => ['nullable', 'integer', 'min:1', 'max:18'],
            'avatar'     => ['nullable', 'string', 'max:255'],
            'parent_pin' => ['nullable', 'string', 'min:4', 'max:8'],
        ]);

        if (! empty($validated['parent_pin'])) {
            $validated['parent_pin'] = Hash::make($validated['parent_pin']);
        }

        $child = ChildProfile::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($child, 201);
    }

    public function update(Request $request, ChildProfile $child): JsonResponse
    {
        abort_if($child->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'name'       => ['sometimes', 'required', 'string', 'max:255'],
            'age'        => ['nullable', 'integer', 'min:1', 'max:18'],
            'avatar'     => ['nullable', 'string', 'max:255'],
            'parent_pin' => ['nullable', 'string', 'min:4', 'max:8'],
        ]);

        if (! empty($validated['parent_pin'])) {
            $validated['parent_pin'] = Hash::make($validated['parent_pin']);
        }

        $child->update($validated);

        return response()->json($child->fresh());
    }

    public function destroy(Request $request, ChildProfile $child): JsonResponse
    {
        abort_if($child->user_id !== $request->user()->id, 403);

        $child->delete();

        return response()->json(['message' => 'تم حذف ملف الطفل بنجاح']);
    }

    public function verifyPin(Request $request, ChildProfile $child): JsonResponse
    {
        abort_if($child->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'parent_pin' => ['required', 'string'],
        ]);

        $storedPin = (string) $child->parent_pin;

        // يدعم كلاً من الرمز المشفر بـ Hash والرمز النصي الافتراضي (مثل 1234)
        $isHashed = str_starts_with($storedPin, '$2y$') || str_starts_with($storedPin, '$argon2');
        $valid = $isHashed
            ? Hash::check($validated['parent_pin'], $storedPin)
            : hash_equals($storedPin, $validated['parent_pin']);

        return response()->json(['valid' => $valid], $valid ? 200 : 422);
    }
}