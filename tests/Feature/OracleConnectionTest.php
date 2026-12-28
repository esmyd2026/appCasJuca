<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Oracle\OracleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OracleConnectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_connection_fails_gracefully_when_oracle_is_unreachable(): void
    {
        $result = app(OracleService::class)->checkConnection();

        $this->assertFalse($result['connected']);
        $this->assertNotEmpty($result['message']);
        $this->assertNull($result['latency_ms']);
    }

    public function test_oracle_page_renders_and_reports_the_connection_as_down(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMINISTRADOR');
        $this->actingAs($admin);

        Livewire::test('pages::oracle.index')
            ->call('test')
            ->assertSet('connected', false);
    }

    public function test_oracle_status_api_endpoint_requires_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $operador = User::factory()->create();
        $operador->assignRole('OPERADOR');

        $this->actingAs($operador, 'sanctum')
            ->getJson('/api/v1/admin/oracle/status')
            ->assertForbidden();
    }

    public function test_oracle_status_api_endpoint_reports_connection_state(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMINISTRADOR');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/admin/oracle/status')
            ->assertOk()
            ->assertJsonPath('data.connected', false);
    }
}
