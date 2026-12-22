<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|min:8|confirmed',
            'avatar_file' => 'nullable|image|max:4096',
        ]);

        $avatarUrl = null;
        if ($request->hasFile('avatar_file')) {
            $path = $request->file('avatar_file')->store('avatars', 'public');
            // اعتماد عنوان وبورت السيرفر المحلي الفعلي تلقائياً لتظهر الصورة بدون مشاكل
            $avatarUrl = $request->getSchemeAndHttpHost() . '/storage/' . $path;
        }

        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'password'   => Hash::make($data['password']),
            'role'       => 'member',
            'role_title' => 'قارئ / عضو 📖',
            'balance'    => 250.00,
            'avatar'     => $avatarUrl,
        ]);

        return response()->json([
            'user'  => $user->fresh(),
            'token' => $user->createToken('web')->plainTextToken,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'البريد أو كلمة المرور غير صحيحة'], 401);
        }

        return response()->json([
            'user'  => $user,
            'token' => $user->createToken('web')->plainTextToken,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'تم تسجيل الخروج بنجاح']);
    }
}