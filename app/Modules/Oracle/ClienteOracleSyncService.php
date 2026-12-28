<?php

namespace App\Modules\Oracle;

use App\Models\Cliente;
use Illuminate\Support\Facades\Date;

class ClienteOracleSyncService
{
    public function __construct(private OracleService $oracleService) {}

    /**
     * @return array<int, string> Mysql field keys available for selection, in display order.
     */
    public function availableFields(): array
    {
        return array_keys(config('oracle_sync.clientes.fields'));
    }

    /**
     * Pushes the selected clientes to Oracle, including only the selected
     * fields (always including the unique key needed to match rows). Each
     * cliente is attempted independently — one failure does not stop the rest.
     *
     * @param  array<int, int>  $clienteIds
     * @param  array<int, string>  $fields  Subset of availableFields().
     * @return array{synced: int, failed: int, errors: array<int, string>}
     */
    public function syncSelected(array $clienteIds, array $fields): array
    {
        $mapping = config('oracle_sync.clientes');

        // Allow-list: only fields declared in config can ever reach the query.
        $fields = array_values(array_intersect($fields, array_keys($mapping['fields'])));

        if (! in_array('uuid', $fields, true)) {
            $fields[] = 'uuid';
        }

        $synced = 0;
        $failed = 0;
        $errors = [];

        foreach (Cliente::whereIn('id', $clienteIds)->get() as $cliente) {
            $columns = [];

            foreach ($fields as $mysqlField) {
                $columns[$mapping['fields'][$mysqlField]] = $cliente->{$mysqlField};
            }

            try {
                $this->oracleService->upsert($mapping['oracle_table'], $mapping['unique_column'], $columns);

                $cliente->update(['oracle_synced_at' => Date::now(), 'oracle_sync_error' => null]);
                $synced++;
            } catch (OracleQueryException $exception) {
                $cliente->update(['oracle_sync_error' => $exception->getMessage()]);
                $errors[] = "{$cliente->nombre} ({$cliente->cedula}): {$exception->getMessage()}";
                $failed++;
            }
        }

        return ['synced' => $synced, 'failed' => $failed, 'errors' => $errors];
    }
}
