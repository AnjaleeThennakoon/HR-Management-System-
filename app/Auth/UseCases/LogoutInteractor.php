<?php

namespace App\Auth\UseCases;

use Illuminate\Support\Facades\Auth;

class LogoutInteractor
{
    public function execute(): void
    {
        Auth::guard('web')->logout();
        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }
}
