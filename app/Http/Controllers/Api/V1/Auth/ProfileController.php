<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    use FormatsApiResponses;

    public function __invoke(Request $request): JsonResponse
    {
        return $this->successResponse(
            data: (new UserResource($request->user()))->resolve(),
            message: 'Perfil obtenido correctamente.',
        );
    }
}
