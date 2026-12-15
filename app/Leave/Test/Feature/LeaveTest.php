<?php

use App\Employee\Entities\Models\Employee;
use App\Leave\Entities\Models\Leave;
use App\Leave\Entities\Models\LeaveSupport;
use App\Leave\Entities\Models\SystemConfiguration;
use App\Notifications\UseCases\LeaveRequestedNotification;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('leave page loads successfully', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->get('/leaves');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('leave list api returns created leaves', function () {
    $user = $this->user;
    Leave::factory()->count(10)->create([
        'employee_id' => Employee::factory(),
    ]);

    $response = $this->actingAs($user)->getJson('/api/leaves');

    $response->assertOk()
        ->assertJsonCount(10, 'leaves');
});

test('leave list displays the email of the user who approved it', function () {
    $approverEmployee = Employee::factory()->create([
        'first_name' => 'Alex',
        'last_name' => 'Approver',
    ]);
    $approver = User::factory()->create([
        'email' => 'leave.approver@example.com',
        'employee_id' => $approverEmployee->employee_id,
    ]);
    $approver->assignRole('admin');
    Leave::factory()->create([
        'status' => 'approved',
        'user_id' => $approver->id,
        'employee_id' => Employee::factory(),
    ]);

    $response = $this->actingAs($approver)->getJson('/api/leaves');

    $response->assertOk()
        ->assertJsonPath('leaves.0.user.name', 'Alex Approver')
        ->assertJsonPath('leaves.0.approved_user', 'Alex Approver')
        ->assertJsonFragment(['email' => 'leave.approver@example.com']);
});

test('Leave can be created', function () {
    $user = $this->user;
    $leaveData = [
        'employee_id' => Employee::factory()->create()->id,
        'leave_type' => 'Annual',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-10',
        'reason' => 'Vacation',
    ];

    $response = $this->actingAs($user)->postJson('/api/leaves', $leaveData);

    $response->assertCreated();
    $this->assertDatabaseCount('leaves', 1);
    $this->assertDatabaseHas('leaves', [
        'employee_id' => $leaveData['employee_id'],
        'leave_type' => 'Annual',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-10',
        'reason' => 'Vacation',
        'status' => 'pending',
    ]);
});

test('Leave can be Updated', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $leave = Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-10',
        'reason' => 'Vacation',
        'status' => 'pending',
    ]);
    $updateData = [
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2024-02-01',
        'end_date' => '2024-02-05',
        'reason' => 'Sick leave',
        'status' => 'approved',
    ];

    $response = $this->actingAs($user)->putJson("/api/leaves/{$leave->id}", $updateData);

    $response->assertOk();
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2024-02-01',
        'end_date' => '2024-02-05',
        'reason' => 'Sick leave',
        'status' => 'approved',
    ]);
});

test('leave approval can be updated', function () {
    $this->travelTo('2026-10-19 15:49:00');
    $user = $this->user;

    $leave = Leave::factory()->create([
        'status' => 'pending',
        'remarks' => null,
        'approved_at' => null,
        'employee_id' => Employee::factory(),
    ]);

    $response = $this->actingAs($user)->postJson('/api/leaves/approval', [
        'leave_id' => $leave->id,
        'employee_id' => $leave->employee_id,
        'status' => 'approved',
        'remarks' => 'Approved by manager.',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'status' => 'approved',
        'remarks' => 'Approved by manager.',
        'approved_at' => '2026-10-19 15:49:00',
        'user_id' => $user->id,
    ]);
});

test('leave approval rejects an invalid status without changing the leave', function () {
    $user = $this->user;
    $leave = Leave::factory()->create([
        'status' => 'pending',
        'employee_id' => Employee::factory(),
    ]);

    $response = $this->actingAs($user)->postJson('/api/leaves/approval', [
        'leave_id' => $leave->id,
        'status' => 'invalid',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['status']);
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'status' => 'pending',
    ]);
});

test('resetting leave approval to pending clears its approval timestamp', function () {
    $user = $this->user;
    $leave = Leave::factory()->create([
        'status' => 'approved',
        'approved_at' => '2026-10-18 10:00:00',
        'employee_id' => Employee::factory(),
    ]);

    $response = $this->actingAs($user)->postJson('/api/leaves/approval', [
        'leave_id' => $leave->id,
        'status' => 'pending',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'status' => 'pending',
        'approved_at' => null,
    ]);
});

test('Leave can be Deleted', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $leave = Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-10',
        'reason' => 'Vacation',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($user)->deleteJson("/api/leaves/{$leave->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('leaves', [
        'id' => $leave->id,
    ]);
});

test('an employee cannot have multiple leave types on the same day', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();

    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-01',
        'leave_type' => 'Annual',
        'status' => 'pending',
    ]);

    $response = $this->actingAs($user)->postJson('/api/leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2024-01-01',
        'end_date' => '2024-01-01',
        'reason' => 'Sick leave',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['leave_type']);
    $this->assertDatabaseCount('leaves', 1);
});

test('leave balance endpoint returns leave counts from system configuration', function () {
    $user = $this->user;
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );
    $employee = Employee::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
    ]));

    $response->assertOk()->assertJson([
        'success' => true,
        'balances' => [
            'Annual' => [
                'max_days' => 14,
                'remaining_days' => 14,
            ],
            'Medical' => [
                'max_days' => 7,
                'remaining_days' => 7,
            ],
            'casual' => [
                'max_days' => 5,
                'remaining_days' => 5,
            ],
        ],
    ]);
});

test('employee remaining leave decreases after taking leave', function () {
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );
    $employee = Employee::factory()->create();
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-01',
        'status' => 'approved',
    ]);

    $remainingDays = LeaveSupport::getRemainingDays(
        $employee->id,
        'Annual',
        2026
    );

    expect($remainingDays)->toBe(13);
    $this->assertDatabaseHas('leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-01',
        'status' => 'approved',
    ]);
});

test('employee can not get the leave, when he get the full leave', function () {
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 0,
            'Medical' => 1,
            'casual' => 0,
        ]]
    );
    $employee = Employee::factory()->create();
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-01',
        'status' => 'approved',
    ]);

    $remainingDays = LeaveSupport::getRemainingDays(
        $employee->id,
        'Medical',
        2026
    );

    expect($remainingDays)->toBe(0);
});

test('employee cannot request leave after using the full allowance', function () {
    $user = $this->user;
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 0,
            'Medical' => 1,
            'casual' => 0,
        ]]
    );
    $employee = Employee::factory()->create();
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-01',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($user)->postJson('/api/leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Medical',
        'start_date' => '2026-10-02',
        'end_date' => '2026-10-02',
        'reason' => 'Follow-up appointment',
        'status' => 'pending',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['leave_type']);
    $this->assertDatabaseCount('leaves', 1);
});

test('employee remaining leave decreases by requested number of days', function () {
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );

    $employee = Employee::factory()->create();

    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-03',
        'status' => 'approved',
    ]);

    expect(
        LeaveSupport::getRemainingDays($employee->id, 'Annual', 2026)
    )->toBe(11);
});

test('leave balance endpoint returns the employee balance for the current year', function () {
    $this->travelTo('2026-10-08 12:00:00');
    $user = $this->user;

    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );
    $employee = Employee::factory()->create();
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-03',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
    ]));

    $response->assertOk()->assertJson([
        'success' => true,
        'balance' => [
            'max_days' => 14,
            'used_days' => 3,
            'remaining_days' => 11,
            'year' => 2026,
        ],
    ]);
});

test('leave balance endpoint rejects unsupported leave types', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();

    $response = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
        'leave_type' => 'Unpaid',
    ]));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('leave_type');
});

test('leave balance endpoint returns 422 for an unknown employee', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => 999999,
        'leave_type' => 'Annual',
    ]));

    $response->assertUnprocessable()
        ->assertJsonValidationErrors('employee_id');
});

test('leave can be created without an end date and defaults to start date', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-15',
        'reason' => 'Single day leave',
        'status' => 'pending',
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-15',
        'end_date' => '2026-10-15',
        'reason' => 'Single day leave',
    ]);
});

test('leave balance endpoint returns all leave balances when leave_type is omitted', function () {
    $this->travelTo('2026-10-08 12:00:00');
    $user = $this->user;
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );
    $employee = Employee::factory()->create();
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-03',
        'status' => 'approved',
    ]);

    $response = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
    ]));

    $response->assertOk()->assertJson([
        'success' => true,
        'balances' => [
            'Annual' => [
                'max_days' => 14,
                'used_days' => 3,
                'remaining_days' => 11,
                'year' => 2026,
            ],
            'Medical' => [
                'max_days' => 7,
                'used_days' => 0,
                'remaining_days' => 7,
                'year' => 2026,
            ],
            'casual' => [
                'max_days' => 5,
                'used_days' => 0,
                'remaining_days' => 5,
                'year' => 2026,
            ],
        ],
    ]);
});

test('updating leave dates updates the leave record and employee remaining leave count', function () {
    $user = $this->user;
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );

    $employee = Employee::factory()->create();
    $leave = Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-05',
        'reason' => 'Initial vacation',
        'status' => 'approved',
    ]);

    expect(LeaveSupport::getRemainingDays($employee->id, 'Annual', 2026))->toBe(9);

    $response = $this->actingAs($user)->putJson("/api/leaves/{$leave->id}", [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-02',
        'reason' => 'Shortened vacation',
        'status' => 'approved',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-02',
        'status' => 'approved',
    ]);

    expect(LeaveSupport::getRemainingDays($employee->id, 'Annual', 2026))->toBe(12);
});

test('leave balance endpoint excludes current leave being updated when calculating remaining count', function () {
    $user = $this->user;
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => [
            'Annual' => 14,
            'Medical' => 7,
            'casual' => 5,
        ]]
    );

    $employee = Employee::factory()->create();
    $leave = Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-04',
        'status' => 'approved',
    ]);

    $respWithout = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
    ]));
    $respWithout->assertOk()->assertJsonPath('balance.remaining_days', 10);

    $respWith = $this->actingAs($user)->getJson('/api/leaves/balance?'.http_build_query([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'exclude_leave_id' => $leave->id,
    ]));
    $respWith->assertOk()->assertJsonPath('balance.remaining_days', 14);
});

test('updating leave status to approved sets approved_at and user_id', function () {
    $this->travelTo('2026-10-27 10:00:00');
    $user = $this->user;

    $employee = Employee::factory()->create();
    $leave = Leave::factory()->create([
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-02',
        'status' => 'pending',
        'approved_at' => null,
        'user_id' => null,
    ]);

    $response = $this->actingAs($user)->putJson("/api/leaves/{$leave->id}", [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-02',
        'reason' => 'Approved request',
        'status' => 'approved',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('leaves', [
        'id' => $leave->id,
        'status' => 'approved',
        'approved_at' => '2026-10-27 10:00:00',
        'user_id' => $user->id,
    ]);
});

test('employee leave submission sends database and broadcast notification to admin', function () {
    Notification::fake();

    Role::findOrCreate('admin', 'web');
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $employee = Employee::factory()->create();
    $user = User::factory()->create([
        'employee_id' => $employee->employee_id,
    ]);

    $this->actingAs($user)
        ->postJson('/api/leaves', [
            'employee_id' => $employee->id,
            'leave_type' => 'Annual',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Family emergency',
        ])
        ->assertCreated();

    $leave = Leave::query()->orderByDesc('id')->firstOrFail();

    Notification::assertSentTo(
        $admin,
        LeaveRequestedNotification::class,
        function (LeaveRequestedNotification $notification, array $channels) use ($leave) {
            return $channels === ['database', 'broadcast']
                && $notification->leaveId === $leave->id
                && $notification->employeeId === $leave->employee_id
                && $notification->reason === 'Family emergency';
        }
    );

    Notification::assertNotSentTo($user, LeaveRequestedNotification::class);
});
