<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        $user = User::query()->create([
            ...$validated,
            'role' => 'CLIENT',
            'is_active' => true,
        ]);

        return response()->json([
            ...$tokens->issue($user),
            'user' => ['name' => $user->name, 'role' => $user->role],
        ], 201);
    }

    public function login(Request $request, JwtTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user === null || ! $user->is_active || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'error' => 'INVALID_CREDENTIALS',
                'message' => 'Nieprawidłowy adres e-mail lub hasło.',
            ], 401);
        }

        return response()->json([
            ...$tokens->issue($user),
            'user' => ['name' => $user->name, 'role' => $user->role],
        ]);
    }
}
