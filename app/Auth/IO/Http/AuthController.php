<?php

namespace App\Auth\IO\Http;

use App\Auth\UseCases\LoginInteractor;
use App\Auth\UseCases\LogoutInteractor;
use App\Auth\UseCases\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $loginRequest, LoginInteractor $loginInteractor): JsonResponse
    {
        $redirectUrl = $loginInteractor->execute($loginRequest->toArray());

        if ($redirectUrl) {
            if ($loginRequest->hasSession()) {
                $loginRequest->session()->regenerate();
            }
            $user = Auth::user();

            return response()->json([
                'message' => 'Signed in successfully.',
                'redirect' => $redirectUrl,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'roles' => $user->getRoleNames()->values(),
                    'employee_id' => $user->employee_id,
                ],
            ]);
        }

        return response()->json([
            'message' => 'Invalid username or password.',
            'errors' => [
                'email' => ['Invalid username or password.'],
            ],
        ], 422);
    }

    public function logout(LogoutInteractor $logoutInteractor): JsonResponse
    {
        $logoutInteractor->execute();

        return response()->json([
            'message' => 'Signed out successfully.',
        ]);
    }
}
