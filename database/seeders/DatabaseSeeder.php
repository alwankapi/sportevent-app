<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);
        $this->call(CoreMasterSeeder::class);

        if (app()->isLocal()) {
            $this->call(DemoPublicSeeder::class);
            $this->call(DemoAdminSeeder::class);
            $this->call(DemoOperatorSeeder::class);
        }
    }
}
