<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ConfirmablePasswordController extends Controller
{
    /**
     * Confirm the user's password for React/API using plain-text.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        if ($request->user()->password !== $request->password) {
            throw ValidationException::withMessages([
                'password' => [__('auth.password')],
            ]);
        }
        $request->session()->put('auth.password_confirmed_at', time());

       
        return response()->json([
            'message' => __('Password confirmed successfully.'),
            'confirmed' => true
        ]);
    }
}
