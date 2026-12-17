<?php

use App\Employee\Entities\Models\Employee;
use App\Notifications\UseCases\SystemNotification;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\SalaryAdvanceNotificationInteractor;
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
        ->assertSee('<div id="app"></div>', false)
        ->assertSee('SalaryAdvancedView');
});

test('employee can view their salary advance requests', function () {
    $employee = Employee::factory()->create();
    $employeeUser = User::factory()->create([
        'employee_id' => $employee->employee_id,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Emergency Issue',
        'status' => 'Pending',
    ]);
    SalaryAdvanced::factory()->count(15)->create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'status' => 'Pending',
    ]);

    $response = $this->actingAs($employeeUser)->getJson('/api/salaryAdvanced');

    $response->assertOk()
        ->assertJsonCount(16)
        ->assertJsonPath('0.id', $salaryAdvanced->id)
        ->assertJsonPath('0.reason', 'Emergency Issue')
        ->assertJsonMissingPath('salary')
        ->assertJsonMissingPath('employees');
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
            'year' => 2026,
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

test('salary advanced can be updated and admin can approve', function () {
    $employee = Employee::factory()->create([
        'salary' => 40000,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Medical Emergency',
        'status' => 'Pending',
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 25000,
        'reason' => 'Medical Emergency',
        'status' => 'Approved',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/salaryAdvanced/{$salaryAdvanced->id}", $payload);

    $response->assertOk()
        ->assertJsonPath('data.id', $salaryAdvanced->id)
        ->assertJsonPath('data.amount', 25000)
        ->assertJsonPath('data.status', 'Approved');
    $this->assertDatabaseHas('salary_advances', $payload);
    $this->assertDatabaseCount('salary_advances', 1);
});

test('salary advanced update fails if amount exceeds basic salary', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-11-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Emergency Issue',
        'status' => 'Pending',
    ]);
    $salaryAdvanced1 = [
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 35000,
        'reason' => 'Emergency Issue',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/salaryAdvanced/{$salaryAdvanced->id}", [$salaryAdvanced1]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['amount']);
    $this->assertDatabaseHas('salary_advances', [
        'id' => $salaryAdvanced->id,
        'amount' => 15000,
    ]);
    $this->assertDatabaseCount('salary_advances', 1);
});

test('employee can delete their own salary advanced request', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);
    $employeeUser = User::factory()->create([
        'employee_id' => $employee->employee_id,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'To be deleted',
        'status' => 'Pending',
    ]);

    $response = $this->actingAs($employeeUser)->deleteJson("/api/salaryAdvanced/{$salaryAdvanced->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('salary_advances', ['id' => $salaryAdvanced->id]);
    $this->assertDatabaseCount('salary_advances', 0);
});

test('admin can reject employee request', function () {
    $employee = Employee::factory()->create([
        'salary' => 40000,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-11-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Medical Emergency',
        'status' => 'Pending',
        'rejectReson' => '',
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Medical Emergency',
        'status' => 'Rejected',
        'rejectReason' => 'Test',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/salaryAdvanced/{$salaryAdvanced->id}", $payload);

    $response->assertOk()
        ->assertJsonPath('data.id', $salaryAdvanced->id)
        ->assertJsonPath('data.status', 'Rejected');
    $this->assertDatabaseHas('salary_advances', [
        'id' => $salaryAdvanced->id,
        'status' => 'Rejected',
    ]);
    $this->assertDatabaseCount('salary_advances', 1);
});

test('employee can not request one moth for many request', function () {
    $employee = Employee::factory()->create([
        'salary' => 30000,
    ]);
    $salaryAdvanced = SalaryAdvanced::create([
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Emergency Issue',
        'status' => 'Pending',
    ]);
    $Payload = [
        'employee_id' => $employee->id,
        'month' => '2026-12-01',
        'year' => 2026,
        'amount' => 15000,
        'reason' => 'Emergency Issue',
    ];

    $response = $this->actingAs($this->user)
        ->putJson("/api/salaryAdvanced/{$salaryAdvanced->id}", [$Payload]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['amount']);
    $this->assertDatabaseHas('salary_advances', [
        'id' => $salaryAdvanced->id,
        'amount' => 15000,
    ]);
    $this->assertDatabaseCount('salary_advances', 1);
});

test('notifies employee with reject reason when salary advance is rejected', function () {
    Notification::fake();

    $employeeUser = User::factory()->create();

    $employee = Employee::factory()->create([
        'user_id' => $employeeUser->id,
        'first_name' => 'Nimali',
        'last_name' => 'Silva',
    ]);

    $advance = SalaryAdvanced::factory()->create([
        'employee_id' => $employee->id,
        'amount' => 25000.00,
        'status' => 'Rejected',
        'rejectReason' => 'Exceeds monthly advance limit',
    ]);

    app(SalaryAdvanceNotificationInteractor::class)->notifyEmployeeOnDecision($advance);

    Notification::assertSentTo(
        $employeeUser,
        SystemNotification::class,
        function (SystemNotification $notification, array $channels) use ($advance): bool {
            return in_array('database', $channels, true)
                && in_array('broadcast', $channels, true)
                && $notification->type === 'salary_advance_rejected'
                && ($notification->data['salary_advance_id'] ?? null) === $advance->id
                && str_contains($notification->message, 'Exceeds monthly advance limit');
        }
    );
});
