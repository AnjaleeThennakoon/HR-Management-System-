<?php

use App\Designation\Entities\Models\Designation;
use App\Department\Entities\Models\Department;
use App\Employee\Entities\Models\Employee;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('employee page loads successfully', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->get('/employees');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('an employee can be created', function () {
    $user = $this->user;
    $department = Department::factory()->create();
    $designation = Designation::factory()->create();
    $payload = [
        'employee_id' => 'EMP001',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'department_id' => $department->id,
        'designation_id' => $designation->id,
        'date_of_birth' => '1995-05-15',
        'gender' => 'Male',
        'nic' => '123456789012',
        'phone' => '0771234567',
        'address' => 'Colombo, Sri Lanka',
        'salary' => 50000,
        'shift_in' => '08:30',
        'shift_out' => '17:30',
    ];

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertCreated();
    $this->assertDatabaseCount('employees', 1);
    $this->assertDatabaseHas('employees', [
        'employee_id' => 'EMP001',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'department_id' => $department->id,
        'designation_id' => $designation->id,
        'date_of_birth' => '1995-05-15',
        'gender' => 'Male',
        'nic' => '123456789012',
        'phone' => '0771234567',
        'address' => 'Colombo, Sri Lanka',
    ]);
});;

test('an employee can be created without a designation', function () {
    $user = $this->user;
    $department = Department::factory()->create();
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP002',
        'department_id' => $department->id,
        'designation_id' => null,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertCreated();
    $this->assertDatabaseHas('employees', [
        'employee_id' => 'EMP002',
        'designation_id' => null,
    ]);
});

test('employee form validation errors are returned on invalid input', function () {
    $user = $this->user;
    $department = Department::factory()->create();
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP001',
        'department_id' => $department->id,
        'first_name' => '',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['first_name']);
});

test('an invalid designation is rejected', function () {
    $user = $this->user;
    $department = Department::factory()->create();
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP003',
        'department_id' => $department->id,
        'designation_id' => 999999,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['designation_id']);
    $this->assertDatabaseCount('employees', 0);
});

test('an employee can be updated', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $department = Department::factory()->create();
    $designation = Designation::factory()->create();
    $employeeData = [
        'employee_id' => $employee->employee_id,
        'department_id' => $department->id,
        'designation_id' => $designation->id,
        'first_name' => 'Bob',
        'last_name' => 'Crime',
        'date_of_birth' => $employee->date_of_birth,
        'gender' => $employee->gender,
        'nic' => $employee->nic,
        'phone' => '0771234567',
        'address' => 'Australia',
        'salary' => 75000,
        'shift_in' => '08:00',
        'shift_out' => '17:00',
    ];

    $response = $this->actingAs($user)->putJson("/api/employees/{$employee->id}", $employeeData);

    $response->assertOk();
    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'department_id' => $department->id,
        'designation_id' => $designation->id,
        'first_name' => 'Bob',
        'last_name' => 'Crime',
        'phone' => '0771234567',
        'address' => 'Australia',
    ]);
});

test('employee update preserves unique employee_id and nic without requiring changes', function () {
    $user = $this->user;
    $employee = Employee::factory()->create([
        'employee_id' => 'EMP999',
        'nic' => '199512345678',
    ]);
    $department = Department::factory()->create();
    $updateData = [
        'employee_id' => 'EMP999',
        'nic' => '199512345678',
        'department_id' => $department->id,
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'date_of_birth' => '1995-05-10',
        'gender' => 'Female',
        'phone' => '0712345678',
        'address' => 'Colombo',
        'salary' => 85000,
        'shift_in' => '09:00',
        'shift_out' => '18:00',
    ];

    $response = $this->actingAs($user)->putJson("/api/employees/{$employee->id}", $updateData);

    $response->assertOk();
    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'employee_id' => 'EMP999',
        'nic' => '199512345678',
        'first_name' => 'Jane',
    ]);
});

test('an employee can be deleted', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();

    $response = $this->actingAs($user)->deleteJson("/api/employees/{$employee->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
});

test('employee nic must be 12 digits or 10 digits followed by v', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP004',
        'nic' => '1234561',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['nic']);
});

test('employee nic accepts 10 digits followed by v', function () {
    $user = $this->user;
    $department = Department::factory()->create();
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP005',
        'department_id' => $department->id,
        'nic' => '1234567890v',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertCreated();
    $this->assertDatabaseHas('employees', ['nic' => '1234567890v']);
});

test('employee phone must contain 10 digits', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP006',
        'phone' => '1234561',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['phone']);
});

test('employee nic must be unique', function () {
    $user = $this->user;
    $employee1 = Employee::factory()->create([
        'employee_id' => 'EMP007',
        'nic' => '123456789012',
    ]);
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP008',
        'nic' => $employee1->nic,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['nic']);
    $this->assertDatabaseCount('employees', 1);
});

test('employee id must be unique', function () {
    $user = $this->user;
    $employee1 = Employee::factory()->create(['employee_id' => 'EMP001']);
    $payload = Employee::factory()->make(['employee_id' => $employee1->employee_id])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['employee_id']);
    $this->assertDatabaseCount('employees', 1);
});

test('employee date of birth must be valid', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP009',
        'date_of_birth' => '2027-08-08',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['date_of_birth']);
});

test('employee gender must be valid', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP010',
        'gender' => 'Other',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['gender']);
});

test('employee salary cannot be negative', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP011',
        'salary' => -1,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['salary']);
});

test('employee salary below 15000 is rejected', function () {
    $user = $this->user;
    Employee::factory()->create([
        'employee_id' => 'EMP007',
        'salary' => 50000,
    ]);
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP008',
        'salary' => 10000,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['salary']);
    $this->assertDatabaseCount('employees', 1);
});

test('employee salary above 350000 is rejected', function () {
    $user = $this->user;
    $payload = Employee::factory()->make([
        'employee_id' => 'EMP012',
        'salary' => 350001,
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/employees', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['salary']);
    $this->assertDatabaseCount('employees', 0);
});
