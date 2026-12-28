<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guest_is_redirected_to_login_from_every_protected_page(): void
    {
        foreach ($this->protectedRouteNames() as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_superadmin_can_render_every_admin_page(): void
    {
        $superadmin = User::factory()->create();
        $superadmin->assignRole('SUPERADMIN');

        $target = User::factory()->create();
        $role = Role::where('name', 'OPERADOR')->first();
        Device::factory()->create();

        $this->actingAs($superadmin);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('users.create'))->assertOk();
        $this->get(route('users.edit', $target))->assertOk();
        $this->get(route('roles.index'))->assertOk();
        $this->get(route('roles.create'))->assertOk();
        $this->get(route('roles.edit', $role))->assertOk();
        $this->get(route('permissions.index'))->assertOk();
        $this->get(route('devices.index'))->assertOk();
        $this->get(route('devices.create'))->assertOk();
        $this->get(route('audit.index'))->assertOk();
        $this->get(route('oracle.index'))->assertOk();
        $this->get(route('oracle.sync-clientes'))->assertOk();
    }

    public function test_user_without_permission_is_forbidden_from_users_page(): void
    {
        $operador = User::factory()->create();
        $operador->assignRole('OPERADOR');

        $this->actingAs($operador)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_deactivated_web_user_is_redirected_to_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /**
     * @return array<int, string>
     */
    private function protectedRouteNames(): array
    {
        return ['dashboard', 'users.index', 'roles.index', 'permissions.index', 'devices.index', 'audit.index', 'oracle.index', 'oracle.sync-clientes'];
    }
}
