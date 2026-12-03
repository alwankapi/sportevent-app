<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! $this->command) {
            throw new RuntimeException('UserSeeder requires an interactive terminal.');
        }

        if ($this->command->call('admin:provision') !== 0) {
            throw new RuntimeException('Account creation cancelled or failed.');
        }
    }
}
