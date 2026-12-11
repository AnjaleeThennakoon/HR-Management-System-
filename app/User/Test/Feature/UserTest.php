<?php

use App\Employee\Entities\Models\Employee;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('employee', 'web');
});

test('admin can create an employee account', function () {
    expect(Schema::hasColumn('users', 'name'))->toBeFalse();
    Role::findOrCreate('admin', 'web');

    $admin = User::factory()->create(['role' => 'admin']);
    $admin->assignRole('admin');

    $employee = Employee::factory()->create([
        'employee_id' => 'EMP001',
        'first_name' => 'Jane',
        'last_name' => 'Employee',
    ]);

    $userData = [
        'name' => 'Jane Employee',
        'email' => 'jane.employee@example.com',
        'password' => 'password123',
        'employee_id' => $employee->employee_id,
    ];

    $this->actingAs($admin)
        ->postJson('/api/users', $userData)
        ->assertCreated();

    $this->assertDatabaseHas('users', [
        'email' => 'jane.employee@example.com',
        'employee_id' => 'EMP001',
    ]);

    $user = User::where('email', 'jane.employee@example.com')->firstOrFail();
    expect($user->name)->toBe('Jane Employee');

    $this->actingAs($admin)
        ->getJson('/api/users')
        ->assertOk()
        ->assertJsonFragment(['email' => 'jane.employee@example.com']);
});

test('admin cannot create more than one account for the same employee ID', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $employee = Employee::factory()->create([
        'employee_id' => 'EMP002',
        'first_name' => 'John',
        'last_name' => 'Employee',
    ]);
    $employeeData = [
        'name' => 'John Employee',
        'email' => 'john.employee@example.com',
        'password' => 'password123',
        'employee_id' => $employee->employee_id,
    ];

    $this->actingAs($admin)
        ->postJson('/api/users', $employeeData)
        ->assertCreated();

    $this->actingAs($admin)
        ->postJson('/api/users', $employeeData)
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'employee_id' => 'This employee already has a login account.',
        ]);

    expect(User::where('employee_id', $employee->employee_id)->count())->toBe(1);
});

test('employee can login and access dashboard', function () {
    $employee = User::factory()->create([
        'email' => 'jane.employee@example.com',
        'password' => bcrypt('password123'),
    ]);
    $employee->assignRole('employee');

    $this->postJson('/api/login', [
        'email' => 'jane.employee@example.com',
        'password' => 'password123',
    ])->assertOk();

    $this->assertAuthenticatedAs($employee);
    $this->actingAs($employee)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('employee and admin can update their own password', function (string $role) {
    $user = User::factory()->create([
        'password' => bcrypt('oldpassword'),
    ]);
    $user->assignRole($role);
    $userData = [
        'name' => $user->name,
        'email' => $user->email,
        'current_password' => 'oldpassword',
        'password' => 'newpassword123',
    ];

    $this->actingAs($user)
        ->putJson("/api/users/{$user->id}", $userData)
        ->assertOk();

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();
})->with(['employee', 'admin']);

test('employee cannot update another employee account', function () {
    $employee = User::factory()->create();
    $employee->assignRole('employee');
    $anotherEmployee = User::factory()->create();

    $this->actingAs($employee)
        ->putJson("/api/users/{$anotherEmployee->id}", [
            'name' => 'Unauthorized Update',
            'email' => 'unauthorized@example.com',
            'password' => 'newpassword123',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('users', [
        'id' => $anotherEmployee->id,
        'email' => $anotherEmployee->email,
    ]);
});

test('admin can delete an employee account', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $this->actingAs($admin)
        ->deleteJson("/api/users/{$employee->id}")
        ->assertOk();

    $this->assertDatabaseMissing('users', [
        'id' => $employee->id,
    ]);
});
