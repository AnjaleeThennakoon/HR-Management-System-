<?php

namespace App\Auth\UseCases;

use App\Auth\UseCases\Data\LoginDTO;
use App\User\Entities\Models\User;
use Illuminate\Support\Facades\Auth;

class LoginInteractor
{
    /**
     * @return string|null Return redirect URL if successful, null if failed
     */
    public function execute(LoginDTO $dto): ?string
    {
        if (Auth::guard('web')->attempt($dto->toCredentials())) {
            $user = Auth::user();

            if (! $user instanceof User) {
                return null;
            }

            if ($user->hasApplicationRole('admin')) {
                return '/dashboard';
            }

            return '/dashboard';
        }

        return null;
    }
}
