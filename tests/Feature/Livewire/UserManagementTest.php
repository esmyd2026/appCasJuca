<?php

namespace Tests\Feature\Livewire;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('ADMINISTRADOR');
        $this->actingAs($this->admin);
    }

    public function test_admin_can_create_a_user_with_roles(): void
    {
        Livewire::test('pages::users.create')
            ->set('name', 'Juan')
            ->set('last_name', 'Pérez')
            ->set('username', 'jperez')
            ->set('email', 'jperez@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('selectedRoles', ['OPERADOR'])
            ->call('save')
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', ['username' => 'jperez', 'email' => 'jperez@example.com']);
        $this->assertTrue(User::where('username', 'jperez')->first()->hasRole('OPERADOR'));
    }

    public function test_create_user_requires_unique_username(): void
    {
        User::factory()->create(['username' => 'taken']);

        Livewire::test('pages::users.create')
            ->set('name', 'Juan')
            ->set('username', 'taken')
            ->set('email', 'new@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('save')
            ->assertHasErrors('username');
    }

    public function test_admin_can_update_a_user_and_its_roles(): void
    {
        $user = User::factory()->create();
        $user->assignRole('CONSULTA');

        Livewire::test('pages::users.edit', ['user' => $user])
            ->set('name', 'Updated Name')
            ->set('selectedRoles', ['SUPERVISOR'])
            ->call('save')
            ->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertTrue($user->hasRole('SUPERVISOR'));
        $this->assertFalse($user->hasRole('CONSULTA'));
    }

    public function test_index_can_deactivate_and_reactivate_a_user(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        Livewire::test('pages::users.index')->call('toggleActive', $user->id);
        $this->assertFalse($user->refresh()->is_active);

        Livewire::test('pages::users.index')->call('toggleActive', $user->id);
        $this->assertTrue($user->refresh()->is_active);
    }

    public function test_index_can_revoke_a_users_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('default');

        Livewire::test('pages::users.index')->call('revokeTokens', $user->id);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_operator_cannot_create_users(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('OPERADOR');
        $this->actingAs($operator);

        Livewire::test('pages::users.index')->call('toggleActive', $this->admin->id)
            ->assertForbidden();
    }
}
