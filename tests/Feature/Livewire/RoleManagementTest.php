<?php

namespace Tests\Feature\Livewire;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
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

    public function test_admin_can_create_a_role_with_permissions(): void
    {
        Livewire::test('pages::roles.create')
            ->set('name', 'ALMACENISTA')
            ->set('selectedPermissions', ['inventory.view', 'inventory.create'])
            ->call('save')
            ->assertRedirect(route('roles.index'));

        $role = Role::where('name', 'ALMACENISTA')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('inventory.view'));
        $this->assertTrue($role->hasPermissionTo('inventory.create'));
        $this->assertFalse($role->hasPermissionTo('inventory.delete'));
    }

    public function test_admin_can_update_a_roles_permissions(): void
    {
        $role = Role::where('name', 'OPERADOR')->firstOrFail();

        Livewire::test('pages::roles.edit', ['role' => $role])
            ->set('selectedPermissions', ['inventory.view'])
            ->call('save')
            ->assertRedirect(route('roles.index'));

        $this->assertTrue($role->fresh()->hasPermissionTo('inventory.view'));
        $this->assertFalse($role->fresh()->hasPermissionTo('inventory.create'));
    }

    public function test_cannot_delete_a_role_that_has_users_assigned(): void
    {
        $role = Role::where('name', 'OPERADOR')->firstOrFail();
        User::factory()->create()->assignRole('OPERADOR');

        Livewire::test('pages::roles.index')->call('delete', $role->id);

        $this->assertDatabaseHas('roles', ['name' => 'OPERADOR']);
    }

    public function test_admin_can_create_a_permission(): void
    {
        Livewire::test('pages::permissions.index')
            ->set('name', 'dispatch.view')
            ->call('create');

        $this->assertDatabaseHas('permissions', ['name' => 'dispatch.view']);
    }

    public function test_permission_name_must_follow_resource_action_convention(): void
    {
        Livewire::test('pages::permissions.index')
            ->set('name', 'invalidname')
            ->call('create')
            ->assertHasErrors('name');
    }

    public function test_cannot_delete_a_permission_assigned_to_a_role(): void
    {
        $permission = Permission::where('name', 'inventory.view')->firstOrFail();

        Livewire::test('pages::permissions.index')->call('delete', $permission->id);

        $this->assertDatabaseHas('permissions', ['name' => 'inventory.view']);
    }
}
