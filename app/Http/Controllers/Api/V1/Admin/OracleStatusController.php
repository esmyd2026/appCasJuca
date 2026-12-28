<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Modules\Oracle\OracleService;
use Illuminate\Http\JsonResponse;

class OracleStatusController extends Controller
{
    use FormatsApiResponses;

    public function __invoke(OracleService $oracleService): JsonResponse
    {
        return $this->successResponse(data: $oracleService->checkConnection());
    }
}
