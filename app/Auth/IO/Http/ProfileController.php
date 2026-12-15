<?php

namespace App\Auth\IO\Http;

use App\Auth\UseCases\Data\AuthUserDTO;
use App\Http\Controllers\Controller;
use App\User\Entities\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function admin(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json([
            'user' => AuthUserDTO::fromModel($user)->toArray(),
        ]);
    }

    public function employee(Request $request): JsonResponse
    {
        return $this->admin($request);
    }
}
