<?php

namespace Tests\Feature\Api;

use App\Models\Device;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_login_with_valid_credentials_and_receives_roles_and_permissions(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);
        $user->assignRole('OPERADOR');

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'secret-password',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.username', $user->username);
        $response->assertJsonPath('data.roles.0', 'OPERADOR');
        $response->assertJsonPath('data.permissions', fn (array $permissions) => in_array('inventory.view', $permissions, true));
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_user_can_login_with_email_instead_of_username(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.id', $user->id);
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('username');
    }

    public function test_login_fails_for_deactivated_user(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('secret-password'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'secret-password',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('username');
    }

    public function test_login_fails_for_a_revoked_device(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);
        $device = Device::factory()->create([
            'user_id' => $user->id,
            'is_active' => false,
            'revoked_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'secret-password',
            'device_id' => $device->uuid,
        ]);

        $response->assertForbidden();
    }

    public function test_login_registers_a_new_device_on_first_contact(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);
        $uuid = (string) Str::uuid();

        $response = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'secret-password',
            'device_id' => $uuid,
            'device_model' => 'Zebra TC21',
            'app_version' => '1.0.0',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('devices', [
            'uuid' => $uuid,
            'user_id' => $user->id,
            'model' => 'Zebra TC21',
        ]);
    }

    public function test_me_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
    }

    public function test_me_endpoint_returns_authenticated_user_profile(): void
    {
        $user = User::factory()->create();
        $user->assignRole('SUPERVISOR');

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/auth/me');

        $response->assertOk();
        $response->assertJsonPath('data.id', $user->id);
        $response->assertJsonPath('data.roles.0', 'SUPERVISOR');
    }

    public function test_deactivated_user_is_rejected_on_subsequent_requests(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('default')->plainTextToken;
        $user->update(['is_active' => false]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
    }

    public function test_user_can_logout_and_token_is_revoked(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-password')]);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => $user->username,
            'password' => 'secret-password',
        ]);
        $token = $login->json('data.token');

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout');

        $response->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
