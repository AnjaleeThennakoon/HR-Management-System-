<?php

namespace App\Auth\IO\Http;

use App\Auth\UseCases\Data\AuthUserDTO;
use App\Auth\UseCases\Data\LoginDTO;
use App\Auth\UseCases\LoginInteractor;
use App\Auth\UseCases\LogoutInteractor;
use App\Auth\UseCases\Requests\LoginRequest;
use App\Http\Controllers\Controller;
use App\User\Entities\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(LoginRequest $loginRequest, LoginInteractor $loginInteractor): JsonResponse
    {
        $dto = LoginDTO::fromRequest($loginRequest);
        $redirectUrl = $loginInteractor->execute($dto);

        if ($redirectUrl) {
            if ($loginRequest->hasSession()) {
                $loginRequest->session()->regenerate();
            }
            $user = Auth::user();

            return response()->json([
                'message' => 'Signed in successfully.',
                'redirect' => $redirectUrl,
                'user' => $user instanceof User
                    ? AuthUserDTO::fromModel($user)->toArray()
                    : null,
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
