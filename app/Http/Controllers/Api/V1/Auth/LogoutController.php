<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Modules\Authentication\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    use FormatsApiResponses;

    public function __invoke(Request $request, AuthService $authService): JsonResponse
    {
        $authService->logout($request->user());

        return $this->successResponse(message: 'Sesión cerrada correctamente.');
    }
}
