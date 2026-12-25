<?php

namespace Modules\DemoData\Database\Seeders;

use Modules\AccessControl\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataDatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default seeding must not recreate demo accounts or business records.
        // Provision an administrator explicitly with buildself:reset-superadmin.
    }
}
