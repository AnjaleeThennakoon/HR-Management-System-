<?php

use App\Attendance\Entities\Models\MonthlyAttendanceFinalized;
use App\Employee\Entities\Models\Employee;
use App\Payroll\Entities\Models\Payroll;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('monthly salary page successfully loads', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->get('/payrolls');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('monthly salary list api returns created payrolls', function () {
    $user = $this->user;
    $payrolls = Payroll::factory()->count(10)->create();

    $response = $this->actingAs($user)->getJson('/api/payrolls');

    $response->assertOk()
        ->assertJsonStructure(['payrolls']);

    foreach ($payrolls as $payroll) {
        $response->assertJsonFragment(['id' => $payroll->id]);
    }
});

test('can generate monthly salary using Basic Salary Only', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    MonthlyAttendanceFinalized::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'total_late_minutes' => 0,
        'total_ot_minutes' => 0,
        'total_no_pay_days' => 0,
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertCreated();
    $this->assertDatabaseHas('payrolls', [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'basic_salary' => 50000,
        'allowances' => 0,
        'deductions' => 4000,
        'net_salary' => 46000,
    ]);
});

test('can generate monthly salary using Allowances and Deductions', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    MonthlyAttendanceFinalized::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'total_late_minutes' => 60,
        'total_ot_minutes' => 120,
        'total_no_pay_days' => 0,
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertCreated()
        ->assertJsonFragment(['message' => 'Monthly payroll has been generated.']);
    $this->assertDatabaseHas('payrolls', [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'basic_salary' => 50000,
        'allowances' => 480.77,
        'deductions' => 4240.38,
        'net_salary' => 46240.38,
    ]);
});

test('can generate monthly salary with non pay days', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    MonthlyAttendanceFinalized::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'total_late_minutes' => 60,
        'total_ot_minutes' => 120,
        'total_no_pay_days' => 2,
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertCreated()
        ->assertJsonFragment(['message' => 'Monthly payroll has been generated.']);
    $this->assertDatabaseHas('payrolls', [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'basic_salary' => 50000,
        'allowances' => 480.77,
        'deductions' => 8086.54,
        'net_salary' => 42394.23,
    ]);
});

test('cannot generate monthly salary if month is not finalized', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'month' => 'This month is not finalized yet.',
        ]);
});

test('cannot process next month salary', function () {
    $this->travelTo('2026-11-02 09:00:00');
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 12,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'month' => 'Cannot process next month salary.',
        ]);
    $this->assertDatabaseCount('payrolls', 0);
});

test('cannot generate duplicate monthly salary for the same month and year', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    MonthlyAttendanceFinalized::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'total_late_minutes' => 60,
        'total_ot_minutes' => 120,
        'total_no_pay_days' => 0,
    ]);
    Payroll::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'month' => 'Payroll for this month has already been generated.',
        ]);
});

test('add epf to the payroll', function () {
    $user = $this->user;
    $employee = Employee::factory()->create(['salary' => 50000]);
    MonthlyAttendanceFinalized::factory()->create([
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'total_late_minutes' => 0,
        'total_ot_minutes' => 0,
        'total_no_pay_days' => 0,
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($user)->postJson('/api/payrolls', $payload);

    $response->assertCreated()
        ->assertJsonFragment(['message' => 'Monthly payroll has been generated.']);
    $this->assertDatabaseHas('payrolls', [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
        'basic_salary' => 50000,
        'allowances' => 0,
        'deductions' => 4000,
        'net_salary' => 46000,
    ]);
});
