<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Modules\Authentication\AuthService;
use Illuminate\Http\JsonResponse;

class LoginController extends Controller
{
    use FormatsApiResponses;

    public function __invoke(LoginRequest $request, AuthService $authService): JsonResponse
    {
        $result = $authService->login(
            login: $request->string('username')->toString(),
            password: $request->string('password')->toString(),
            deviceUuid: $request->input('device_id'),
            deviceModel: $request->input('device_model'),
            appVersion: $request->input('app_version'),
        );

        return $this->successResponse(
            data: [
                'token' => $result['token'],
                'token_type' => 'Bearer',
                ...(new UserResource($result['user']))->resolve(),
            ],
            message: 'Autenticación exitosa.',
        );
    }
}
