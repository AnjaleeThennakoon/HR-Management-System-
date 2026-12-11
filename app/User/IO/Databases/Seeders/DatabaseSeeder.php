<?php

namespace App\User\IO\Databases\Seeders;

use App\Auth\IO\Database\Seeders\AdminRoleSeeder;
use App\Employee\IO\Databases\Seeders\EmployeeRoleSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminRoleSeeder::class,
            InitialUsersSeeder::class,
            EmployeeRoleSeeder::class,
        ]);
    }
}
