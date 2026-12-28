<?php

namespace Tests\Feature\Livewire;

use App\Models\Device;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMINISTRADOR');
        $this->actingAs($admin);
    }

    public function test_admin_can_register_a_device_and_assign_it_to_a_user(): void
    {
        $user = User::factory()->create();
        $uuid = (string) Str::uuid();

        Livewire::test('pages::devices.create')
            ->set('uuid', $uuid)
            ->set('model', 'Zebra TC21')
            ->set('user_id', $user->id)
            ->call('save')
            ->assertRedirect(route('devices.index'));

        $this->assertDatabaseHas('devices', ['uuid' => $uuid, 'user_id' => $user->id]);
    }

    public function test_admin_can_revoke_a_device(): void
    {
        $device = Device::factory()->create(['is_active' => true]);

        Livewire::test('pages::devices.index')->call('revoke', $device->id);

        $device->refresh();
        $this->assertFalse($device->is_active);
        $this->assertNotNull($device->revoked_at);
    }

    public function test_revoking_a_device_deletes_its_token(): void
    {
        $user = User::factory()->create();
        $device = Device::factory()->create(['user_id' => $user->id]);
        $user->createToken($device->uuid);

        Livewire::test('pages::devices.index')->call('revoke', $device->id);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
