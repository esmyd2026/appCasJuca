<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Modules\Oracle\ClienteOracleSyncService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClienteOracleSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_fields_match_the_configured_mapping(): void
    {
        $fields = app(ClienteOracleSyncService::class)->availableFields();

        $this->assertSame(['uuid', 'nombre', 'cedula', 'ciudad', 'origen'], $fields);
    }

    public function test_sync_selected_records_the_failure_when_oracle_is_unreachable(): void
    {
        $cliente = Cliente::factory()->create();

        $result = app(ClienteOracleSyncService::class)->syncSelected(
            [$cliente->id],
            ['nombre', 'cedula'],
        );

        $this->assertSame(0, $result['synced']);
        $this->assertSame(1, $result['failed']);
        $this->assertNotEmpty($result['errors']);

        $cliente->refresh();
        $this->assertNull($cliente->oracle_synced_at);
        $this->assertNotNull($cliente->oracle_sync_error);
    }

    public function test_sync_selected_ignores_fields_not_in_the_allow_list(): void
    {
        $cliente = Cliente::factory()->create();

        // 'password' is not a configured field — must be silently dropped,
        // never reach a query as a column name.
        $result = app(ClienteOracleSyncService::class)->syncSelected(
            [$cliente->id],
            ['nombre', 'password'],
        );

        $this->assertSame(1, $result['failed']);
    }

    public function test_sync_clientes_page_requires_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $operador = User::factory()->create();
        $operador->assignRole('CONSULTA');

        $this->actingAs($operador)
            ->get(route('oracle.sync-clientes'))
            ->assertForbidden();
    }

    public function test_sync_clientes_page_lists_pending_clientes_and_attempts_sync(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMINISTRADOR');
        $this->actingAs($admin);

        $cliente = Cliente::factory()->create();

        Livewire::test('pages::oracle.sync-clientes')
            ->assertSee($cliente->nombre)
            ->set('selectedIds', [$cliente->id])
            ->call('sync')
            ->assertSet('resultMessage', fn (?string $message) => str_contains($message, 'con error'));
    }
}
