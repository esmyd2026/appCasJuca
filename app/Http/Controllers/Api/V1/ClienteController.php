<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\FormatsApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClienteRequest;
use App\Models\Cliente;
use App\Modules\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;

class ClienteController extends Controller
{
    use FormatsApiResponses;

    /**
     * Stores a cliente captured on the device. Upserts by the client-generated
     * uuid, so a sync-queue retry updates the same record instead of
     * duplicating it.
     */
    public function __invoke(StoreClienteRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $data = $request->validated();

        $cliente = Cliente::updateOrCreate(
            ['uuid' => $data['uuid']],
            [
                'user_id' => $request->user()->id,
                'device_uuid' => $data['device_id'] ?? null,
                'nombre' => $data['nombre'],
                'cedula' => $data['cedula'],
                'ciudad' => $data['ciudad'] ?? null,
                'origen' => $data['origen'] ?? null,
            ],
        );

        $auditLogger->log('clientes.store', $cliente, ['nombre' => $cliente->nombre]);

        return $this->successResponse(
            data: ['id' => $cliente->id, 'uuid' => $cliente->uuid],
            message: 'Cliente guardado correctamente.',
            status: $cliente->wasRecentlyCreated ? 201 : 200,
        );
    }
}
