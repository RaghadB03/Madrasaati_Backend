<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
            'phone' => preg_replace('/\s+/', '', (string) $request->phone),
            'name'  => trim((string) $request->name),
            'city'  => trim((string) $request->city),
        ]);

        $validated = $request->validate([
            'name'  => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],

            // ليبيا: 09xxxxxxxx أو +2189xxxxxxxx
            'phone' => ['required', 'string', 'max:20', 'regex:/^(09\d{8}|\+2189\d{8})$/'],

            'city' => ['nullable', 'string', 'max:255'],

            'terms_accepted' => ['accepted'],

            'password' => ['required', 'confirmed', 'min:8', Rules\Password::defaults()],
        ], [
            'phone.regex' => 'Phone must be like 0912345678 or +218912345678.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'city' => $validated['city'] ?? null,
            'terms_accepted' => true,
            'role' => 'parent',
            'password' => Hash::make($validated['password']),
        ]);

        event(new Registered($user));
        Auth::login($user);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',

            // keep old key too (backward compatible)
            'token' => $token,
            'role' => $user->role,
        ], 201);
    }
}

