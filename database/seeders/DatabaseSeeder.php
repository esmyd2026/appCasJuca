<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * One test account per role, all with password "password", so every
     * permission level can be exercised from the admin panel or the app
     * without having to create users manually. Username doubles as the
     * role name in lowercase.
     *
     * @var array<string, array{name: string, last_name: string}>
     */
    private const TEST_ACCOUNTS = [
        'SUPERADMIN' => ['name' => 'Super', 'last_name' => 'Admin'],
        'ADMINISTRADOR' => ['name' => 'Ana', 'last_name' => 'Administradora'],
        'SUPERVISOR' => ['name' => 'Sergio', 'last_name' => 'Supervisor'],
        'OPERADOR' => ['name' => 'Oscar', 'last_name' => 'Operador'],
        'CONSULTA' => ['name' => 'Carla', 'last_name' => 'Consulta'],
    ];

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        foreach (self::TEST_ACCOUNTS as $role => $attributes) {
            $username = strtolower($role);

            $user = User::firstOrCreate(
                ['username' => $username],
                [
                    'name' => $attributes['name'],
                    'last_name' => $attributes['last_name'],
                    'email' => "{$username}@casjuca.test",
                    'password' => 'password',
                ],
            );

            $user->syncRoles([$role]);
        }
    }
}
