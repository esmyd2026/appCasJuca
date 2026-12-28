<?php

namespace App\Modules\Oracle;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Centralizes all access to the BAAN ERP's Oracle database.
 *
 * Reads are safe against any table. Writes (upsert) are a deliberate,
 * separate capability meant only for tables this application owns and
 * created itself (sync bridge tables like "clientes") — never for BAAN's
 * original ERP tables, per project policy. Table/column identifiers passed
 * here must always come from this app's own config, never directly from
 * user input, since identifiers can't be parameter-bound.
 */
class OracleService
{
    private const CONNECTION = 'oracle';

    /**
     * @return array{connected: bool, message: string, latency_ms: float|null}
     */
    public function checkConnection(): array
    {
        $startedAt = microtime(true);

        try {
            DB::connection(self::CONNECTION)->select('select 1 from dual');

            return [
                'connected' => true,
                'message' => 'Conexión establecida correctamente.',
                'latency_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ];
        } catch (Throwable $exception) {
            $this->logFailure('oracle.connection_check_failed', $exception);

            return [
                'connected' => false,
                'message' => 'No fue posible conectar con Oracle. Revise la configuración y la disponibilidad del servidor.',
                'latency_ms' => null,
            ];
        }
    }

    /**
     * Read-only, parametrized select against Oracle. Never interpolate
     * table or column names coming from user input into $query.
     *
     * @param  array<int|string, mixed>  $bindings
     * @return array<int, object>
     */
    public function select(string $query, array $bindings = []): array
    {
        try {
            return DB::connection(self::CONNECTION)->select($query, $bindings);
        } catch (Throwable $exception) {
            $this->logFailure('oracle.query_failed', $exception);

            throw new OracleQueryException(
                'La consulta a Oracle no pudo completarse. Intente nuevamente más tarde.',
                previous: $exception,
            );
        }
    }

    /**
     * Inserts or updates one row in an Oracle table this application owns.
     * $table and array_keys($columns) must come from trusted config, never
     * raw user input — they are interpolated as identifiers because SQL does
     * not allow binding them as parameters. Values are always bound.
     *
     * @param  array<string, mixed>  $columns  Column => value, including $uniqueColumn.
     */
    public function upsert(string $table, string $uniqueColumn, array $columns): void
    {
        try {
            $existing = DB::connection(self::CONNECTION)->selectOne(
                "select count(*) as cnt from {$table} where {$uniqueColumn} = ?",
                [$columns[$uniqueColumn]],
            );

            if ($existing && (int) $existing->cnt > 0) {
                $this->updateRow($table, $uniqueColumn, $columns);
            } else {
                $this->insertRow($table, $columns);
            }
        } catch (Throwable $exception) {
            $this->logFailure('oracle.upsert_failed', $exception);

            throw new OracleQueryException(
                'No se pudo escribir en Oracle. Intente nuevamente más tarde.',
                previous: $exception,
            );
        }
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function updateRow(string $table, string $uniqueColumn, array $columns): void
    {
        $bindings = [];
        $setClauses = [];

        foreach ($columns as $column => $value) {
            if ($column === $uniqueColumn) {
                continue;
            }

            $setClauses[] = "{$column} = ?";
            $bindings[] = $value;
        }

        $bindings[] = $columns[$uniqueColumn];

        $sql = "update {$table} set ".implode(', ', $setClauses)." where {$uniqueColumn} = ?";

        DB::connection(self::CONNECTION)->update($sql, $bindings);
    }

    /**
     * @param  array<string, mixed>  $columns
     */
    private function insertRow(string $table, array $columns): void
    {
        $columnList = implode(', ', array_keys($columns));
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $sql = "insert into {$table} ({$columnList}) values ({$placeholders})";

        DB::connection(self::CONNECTION)->insert($sql, array_values($columns));
    }

    private function logFailure(string $event, Throwable $exception): void
    {
        Log::error($event, [
            'exception' => $exception->getMessage(),
            'connection' => self::CONNECTION,
        ]);
    }
}
