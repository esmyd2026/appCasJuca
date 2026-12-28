<?php

namespace Tests\Feature\Api;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_store_a_cliente(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $uuid = (string) Str::uuid();

        $response = $this->postJson('/api/v1/clientes', [
            'uuid' => $uuid,
            'nombre' => 'Juan Pérez',
            'cedula' => '0102030405',
            'ciudad' => 'Cuenca',
            'origen' => 'App móvil',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('clientes', [
            'uuid' => $uuid,
            'nombre' => 'Juan Pérez',
            'user_id' => $user->id,
        ]);
    }

    public function test_storing_the_same_uuid_again_updates_instead_of_duplicating(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $uuid = (string) Str::uuid();

        $this->postJson('/api/v1/clientes', [
            'uuid' => $uuid,
            'nombre' => 'Juan Pérez',
            'cedula' => '0102030405',
        ])->assertCreated();

        $response = $this->postJson('/api/v1/clientes', [
            'uuid' => $uuid,
            'nombre' => 'Juan Pérez Actualizado',
            'cedula' => '0102030405',
        ]);

        $response->assertOk();
        $this->assertSame(1, Cliente::where('uuid', $uuid)->count());
        $this->assertDatabaseHas('clientes', ['uuid' => $uuid, 'nombre' => 'Juan Pérez Actualizado']);
    }

    public function test_storing_a_cliente_requires_nombre_cedula_and_uuid(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/v1/clientes', []);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['uuid', 'nombre', 'cedula']);
    }

    public function test_guest_cannot_store_a_cliente(): void
    {
        $response = $this->postJson('/api/v1/clientes', [
            'uuid' => (string) Str::uuid(),
            'nombre' => 'Juan Pérez',
            'cedula' => '0102030405',
        ]);

        $response->assertUnauthorized();
    }
}
