<?php

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use App\Leave\Entities\Models\Leave;
use App\Leave\Entities\Models\SystemConfiguration;
use App\Payroll\Entities\Models\Payroll;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('employee', 'web');
});

test('employee dashboard and record lists contain only the signed-in employee data', function () {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    $user = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'employee',
    ]);
    $user->assignRole('employee');

    Attendance::factory()->for($employee)->create([
        'date' => today()->toDateString(),
        'in_time' => '08:30:00',
    ]);
    Attendance::factory()->for($otherEmployee)->create([
        'date' => today()->toDateString(),
        'in_time' => '08:30:00',
    ]);

    $leave = Leave::factory()->for($employee)->create([
        'start_date' => today()->toDateString(),
        'end_date' => today()->toDateString(),
        'status' => 'pending',
        'user_id' => $user->id,
    ]);
    Leave::factory()->for($otherEmployee)->create([
        'start_date' => today()->toDateString(),
        'end_date' => today()->toDateString(),
        'status' => 'pending',
    ]);

    Payroll::factory()->for($employee)->create();
    Payroll::factory()->for($otherEmployee)->create();

    $dashboard = $this->actingAs($user)->getJson('/api/dashboard');

    $dashboard->assertOk()
        ->assertJsonPath('stats.employees', 0)
        ->assertJsonPath('stats.presentToday', 1)
        ->assertJsonPath('stats.pendingLeaves', 1)
        ->assertJsonPath('stats.payrolls', 1)
        ->assertJsonPath('recentLeaves.0.id', $leave->id)
        ->assertJsonCount(1, 'recentLeaves');

    $this->getJson('/api/employees')
        ->assertOk()
        ->assertJsonCount(1, 'employees')
        ->assertJsonPath('employees.0.id', $employee->id);

    $this->getJson('/api/attendance')
        ->assertOk()
        ->assertJsonCount(1, 'attendances')
        ->assertJsonPath('attendances.0.employee_id', $employee->id);

    $this->getJson('/api/leaves')
        ->assertOk()
        ->assertJsonCount(1, 'leaves')
        ->assertJsonPath('leaves.0.id', $leave->id);

    $this->getJson('/api/payrolls')
        ->assertOk()
        ->assertJsonCount(1, 'payrolls.data')
        ->assertJsonPath('payrolls.data.0.employee_id', $employee->id);
});

test('employee account without a linked employee sees no employee records', function () {
    $otherEmployee = Employee::factory()->create();
    $user = User::factory()->create(['role' => 'employee']);
    $user->assignRole('employee');

    Attendance::factory()->for($otherEmployee)->create();
    Leave::factory()->for($otherEmployee)->create();
    Payroll::factory()->for($otherEmployee)->create();

    $this->actingAs($user)->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('stats.presentToday', 0)
        ->assertJsonPath('stats.pendingLeaves', 0)
        ->assertJsonPath('stats.payrolls', 0)
        ->assertJsonCount(0, 'recentLeaves');

    $this->getJson('/api/employees')
        ->assertOk()
        ->assertJsonCount(0, 'employees');

    $this->getJson('/api/attendance')
        ->assertOk()
        ->assertJsonCount(0, 'attendances');

    $this->getJson('/api/leaves')
        ->assertOk()
        ->assertJsonCount(0, 'leaves');

    $this->getJson('/api/payrolls')
        ->assertOk()
        ->assertJsonCount(0, 'payrolls.data');
});

test('employee cannot access another employee profile or change restricted profile fields', function () {
    $employee = Employee::factory()->create(['salary' => 100000]);
    $otherEmployee = Employee::factory()->create();
    $user = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'employee',
    ]);
    $user->assignRole('employee');

    $profileData = [
        'employee_id' => 'EMP'.fake()->unique()->numerify('####'),
        'department_id' => $employee->department_id,
        'designation_id' => $employee->designation_id,
        'first_name' => 'Updated',
        'last_name' => $employee->last_name,
        'date_of_birth' => optional($employee->date_of_birth)->format('Y-m-d') ?? (string) $employee->date_of_birth,
        'gender' => $employee->gender,
        'nic' => fake()->unique()->numerify('199#########'),
        'phone' => '0771234567',
        'address' => 'Updated address',
        'salary' => 250000,
        'shift_in' => '08:00',
        'shift_out' => '17:00',
    ];

    $this->actingAs($user)->putJson("/api/employees/{$otherEmployee->id}", $profileData)
        ->assertNotFound();

    $this->putJson("/api/employees/{$employee->id}", $profileData)->assertOk();

    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'first_name' => 'Updated',
        'phone' => '0771234567',
        'salary' => 100000,
    ]);
});

test('employee leave requests are bound to their own profile and cannot set approval status', function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('employee', 'web');
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    $user = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'employee',
    ]);
    $user->assignRole('employee');
    SystemConfiguration::query()->where('key', 'leave')->update([
        'value' => ['Annual' => 12, 'Medical' => 12, 'casual' => 6],
    ]);
    $payload = [
        'employee_id' => $otherEmployee->id,
        'leave_type' => 'Annual',
        'start_date' => today()->addDay()->toDateString(),
        'end_date' => today()->addDay()->toDateString(),
        'reason' => 'Personal leave',
    ];

    $this->actingAs($user)->postJson('/api/leaves', $payload + ['status' => 'approved'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->postJson('/api/leaves', $payload)
        ->assertCreated()
        ->assertJsonPath('data.employee_id', $employee->id)
        ->assertJsonPath('data.status', 'pending');

    $this->assertDatabaseHas('leaves', [
        'employee_id' => $employee->id,
        'status' => 'pending',
        'reason' => 'Personal leave',
    ]);
    $this->assertDatabaseMissing('leaves', [
        'employee_id' => $otherEmployee->id,
        'reason' => 'Personal leave',
    ]);
});
