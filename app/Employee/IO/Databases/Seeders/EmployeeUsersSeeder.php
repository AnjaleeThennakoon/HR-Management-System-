<?php

namespace App\Employee\IO\Databases\Seeders;

use App\User\Entities\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EmployeeUsersSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('employee', 'web');

        $employee = User::firstOrCreate(
            ['email' => 'employee@hr.com'],
            [
                'password' => Hash::make('password123'),
            ]
        );

        $employee->assignRole('employee');
    }
}
