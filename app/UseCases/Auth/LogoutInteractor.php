<?php

namespace App\UseCases\Auth;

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
