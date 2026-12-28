<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Connectivity/sync smoke test, not a real operational module: lets the
 * mobile app push one arbitrary note through the full offline-sync pipeline
 * (queue -> network -> auth -> backend) so that path can be verified end to
 * end against a real device before any real module depends on it.
 */
class SyncTestController extends Controller
{
    use FormatsApiResponses;

    public function __invoke(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
            'device_id' => ['nullable', 'string'],
        ]);

        $log = $auditLogger->log('sync.test', metadata: [
            'note' => $data['note'],
            'device_id' => $data['device_id'] ?? null,
        ]);

        return $this->successResponse(
            data: ['id' => $log->id, 'received_at' => $log->created_at],
            message: 'Dato sincronizado correctamente.',
        );
    }
}
