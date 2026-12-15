<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserStoreRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(private readonly UserService $service) {}

    public function register(UserStoreRequest $request)
    {
        $user = $this->service->register($request->validated());

        return response()->json([
            'message' => 'Your mono_style account has been created successfully',
            'user' => UserResource::make($user),
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('web')->once($credentials)) {
            abort(401);
        }

        $user = Auth::guard('web')->user();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => UserResource::make($user),
        ], 200);
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof \Laravel\Sanctum\TransientToken) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        } else {
            $token->delete();
        }

        return response()->json([
            'message' => 'User Loggedout Successfully',
        ], 200);
    }
}
