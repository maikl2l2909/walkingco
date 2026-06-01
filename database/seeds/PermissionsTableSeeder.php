<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

/**
 * Class PermissionsTableSeeder
 */
class PermissionsTableSeeder extends Seeder
{
    /**
     * @var array
     */
    private const NEW_PERMISSIONS = [
        'Edit customer point',
        'Staff Accounts'
    ];

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (self::NEW_PERMISSIONS as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}