<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Hash;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function register(Request $request)
    {
        // Registration logic for admin users
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Hash password
        $data['password'] = Hash::make($data['password']);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'type' => 'admin',
        ]);
        $user->assignRole('admin');
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User registered successfully',
            'User' => $user,
            'token' => $token,

        ], 201);
    }

    public function login(Request $request)
    {
        // Login logic for admin users
        $data = $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isAdmin()) {
            return response()->json([
                'message' => 'Invalid credentials or not an admin user',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'User logged in successfully',
            'User' => $user,
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request)
    {
        // Logout logic
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'User logged out successfully',
        ], 200);
    }

    public function me(Request $request)
    {
        // Get authenticated user details
        return response()->json([
            'user' => $request->user(),
        ], 200);
    }

    public function getAccessToken(Request $request)
    {

        return response()->json([
            'token' => $request->user()->currentAccessToken()->plainTextToken,
        ], 200);
    }
}
