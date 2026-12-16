<?php

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('salary advanced page load successfully', function () {
    $response = $this->actingAs($this->user)->get('/salaryAdvanced');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('employee can request advance salary', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);
    $employeeUser = User::factory()->create([
        'employee_id' => $employee->employee_id,
    ]);
    $payload = [
        'reason' => 'Emergency Issue',
        'amount' => 20000,
        'month' => '2026-12-01',
        'year' => 2026,
    ];

    $response = $this->actingAs($employeeUser)->postJson('/api/salaryAdvanced', $payload);

    $response->assertCreated()
        ->assertJsonPath('data.employee_id', $employee->id)
        ->assertJsonPath('data.status', 'Pending');
    $this->assertDatabaseHas('salary_advances', [
        'employee_id' => $employee->id,
        'reason' => 'Emergency Issue',
        'amount' => 20000,
        'month' => '2026-12-01',
        'year' => 2026,
        'status' => 'Pending',
    ]);
});

test('advance salary must be greater than 0 and not exceed basic salary', function () {
    $employee = Employee::factory()->create(['salary' => 30000]);

    $invalidPayloads = [
        ['employee_id' => $employee->id,
            'reason' => 'Emergency',
            'amount' => 0,
            'month' => '2026-12-01',
            'year' => 2026
        ],
        ['employee_id' => $employee->id,
            'reason' => 'Emergency',
            'amount' => 35000,
            'month' => '2026-12-01',
            'year' => 2026],
    ];

    foreach ($invalidPayloads as $payload) {
        $this->actingAs($this->user)
            ->postJson('/api/salaryAdvanced', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    $this->assertDatabaseCount('salary_advances', 0);
});

test('salary advanced can be updated and admin can approved', function () {
    $employee = Employee::factory()->create([
        'salary' => 40000,
    ]);

    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Medical Emergency ',
        'remarks' => ' remarks',
        'status' => 'Pending',
    ]);

    $payload = [
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 25000,
        'reason' => 'Medical Emergency',
        'remarks' => 'remarks',
        'status' => 'Approved',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/salaryAdvanced/{$salaryAdvanced->id}", $payload);

    $response->assertOk()
        ->assertJsonPath('data.id', $salaryAdvanced->id)
        ->assertJsonPath('data.amount', 25000)
        ->assertJsonPath('data.status', 'Approved');

    $this->assertDatabaseHas('salary_advances', [
        'id' => $salaryAdvanced->id,
        'amount' => 25000,
        'reason' => 'Medical Emergency',
        'status' => 'Approved',
    ]);
});

test('salary advanced update fails if amount exceeds basic salary', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);

    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Emergency Issue',
        'remarks' => 'Test',
        'status' => 'Pending',
    ]);

    $response = $this->actingAs($this->user)
        ->putJson("/salaryAdvanced/{$salaryAdvanced->id}", [
            'employee_id' => $employee->id,
            'month' => '2026-12-01',
            'year' => 2026,
            'amount' => 35000,
            'reason' => 'Emergency Issue',
        ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['amount']);

    $this->assertDatabaseHas('salary_advances', [
        'id' => $salaryAdvanced->id,
        'amount' => 15000,
    ]);
});

test('salary advanced can be deleted', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);

    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'To be deleted',
        'remarks' => 'Test',
        'status' => 'Pending',
    ]);

    $response = $this->actingAs($this->user)
        ->deleteJson("/salaryAdvanced/{$salaryAdvanced->id}");

    $response->assertOk();

    $this->assertDatabaseMissing('salary_advances', [
        'id' => $salaryAdvanced->id,
    ]);
});
