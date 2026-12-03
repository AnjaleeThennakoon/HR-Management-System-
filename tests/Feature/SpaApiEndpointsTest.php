<?php

use App\Jobs\ProcessAttendanceCsv;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::create(['name' => 'admin']);
    $this->admin = User::factory()->create([
        'email' => 'admin@hr.test',
        'password' => bcrypt('password123'),
    ]);
    $this->admin->assignRole('admin');
});

test('designations api handles hierarchy crud and auto-recalculates levels', function () {
    $ceoResponse = $this->actingAs($this->admin)->postJson('/api/designations', [
        'name' => 'CEO',
        'upper_level' => null,
    ])->assertCreated();

    $ceoId = $ceoResponse->json('data.id');

    $ctoResponse = $this->actingAs($this->admin)->postJson('/api/designations', [
        'name' => 'CTO',
        'upper_level' => $ceoId,
    ])->assertCreated();

    $ctoId = $ctoResponse->json('data.id');

    $devResponse = $this->actingAs($this->admin)->postJson('/api/designations', [
        'name' => 'Engineer',
        'upper_level' => $ctoId,
    ])->assertCreated();

    expect($ceoResponse->json('data.level'))->toBe(1)
        ->and($ctoResponse->json('data.level'))->toBe(2)
        ->and($devResponse->json('data.level'))->toBe(3);

    $this->actingAs($this->admin)->putJson("/api/designations/{$devResponse->json('data.id')}", [
        'name' => 'Engineer',
        'upper_level' => $ceoId,
    ])->assertOk();

    $this->assertDatabaseHas('designations', ['id' => $devResponse->json('data.id'), 'level' => 2]);
    $this->assertDatabaseHas('designations', ['id' => $ctoId, 'level' => 3]);

    $this->actingAs($this->admin)->putJson("/api/designations/{$ceoId}", [
        'name' => 'CEO',
        'upper_level' => $ceoId,
    ])->assertUnprocessable()->assertJsonValidationErrors('upper_level');
});

test('attendance api updates record without false duplicate error and returns 202 for csv upload', function () {
    $employee = Employee::factory()->create();
    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '08:30',
        'out_time' => '17:30',
    ]);

    $this->actingAs($this->admin)->putJson("/api/attendance/{$attendance->id}", [
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '09:00',
        'out_time' => '18:00',
    ])->assertOk();

    $this->assertDatabaseHas('attendances', [
        'id' => $attendance->id,
        'in_time' => '09:00:00',
    ]);

    Storage::fake('local');
    Queue::fake([ProcessAttendanceCsv::class]);

    $file = UploadedFile::fake()->createWithContent(
        'attendance.csv',
        "employee_id,date,in_time,out_time\n{$employee->employee_id},2026-10-16,08:30,17:30\n"
    );

    $uploadResponse = $this->actingAs($this->admin)
        ->postJson('/api/attendance/upload', ['csv_file' => $file])
        ->assertStatus(202)
        ->assertJsonStructure(['message', 'attendance_import_id']);

    $importId = $uploadResponse->json('attendance_import_id');

    $this->actingAs($this->admin)
        ->getJson("/api/attendance/imports/{$importId}/status")
        ->assertOk()
        ->assertJsonPath('id', $importId)
        ->assertJsonPath('status', 'queued');
});

test('leaves api supports crud, balance check, update excluding self, and approval with remarks', function () {
    SystemConfiguration::updateOrCreate(
        ['key' => 'leave'],
        ['value' => ['Annual' => 14, 'Medical' => 7, 'casual' => 5]]
    );

    $employee = Employee::factory()->create();

    $createResponse = $this->actingAs($this->admin)->postJson('/api/leaves', [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-03',
        'reason' => 'Family trip',
    ])->assertCreated();

    $leaveId = $createResponse->json('data.id');

    $this->actingAs($this->admin)->postJson('/api/leaves/approval', [
        'leave_id' => $leaveId,
        'status' => 'approved',
        'remarks' => 'Approved by admin',
    ])->assertOk();

    $this->assertDatabaseHas('leaves', [
        'id' => $leaveId,
        'status' => 'approved',
        'remarks' => 'Approved by admin',
        'user_id' => $this->admin->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson("/api/leaves/balance?employee_id={$employee->id}&exclude_leave_id={$leaveId}")
        ->assertOk()
        ->assertJsonPath('balances.Annual.remaining_days', 14);

    $this->actingAs($this->admin)->putJson("/api/leaves/{$leaveId}", [
        'employee_id' => $employee->id,
        'leave_type' => 'Annual',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-02',
        'reason' => 'Shortened trip',
    ])->assertOk();

    $this->actingAs($this->admin)->getJson('/api/leaves')
        ->assertOk()
        ->assertJsonPath('leaves.0.id', $leaveId);

    $this->actingAs($this->admin)->deleteJson("/api/leaves/{$leaveId}")
        ->assertOk();

    $this->assertDatabaseMissing('leaves', ['id' => $leaveId]);
});

test('profile, password change, login, and logout work via api endpoints', function () {
    $headers = ['Referer' => 'http://hr_system.test'];

    $this->withHeaders($headers)->postJson('/api/login', [
        'email' => 'admin@hr.test',
        'password' => 'wrong-pass',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->withHeaders($headers)->postJson('/api/login', [
        'email' => 'admin@hr.test',
        'password' => 'password123',
    ])->assertOk()->assertJsonPath('user.email', 'admin@hr.test');

    $this->actingAs($this->admin)->getJson('/api/profile')
        ->assertOk()
        ->assertJsonPath('user.id', $this->admin->id);

    $this->actingAs($this->admin)->putJson("/api/users/{$this->admin->id}", [
        'email' => $this->admin->email,
        'current_password' => 'wrong-current',
        'password' => 'newpassword123',
    ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

    $this->actingAs($this->admin)->putJson("/api/users/{$this->admin->id}", [
        'email' => $this->admin->email,
        'current_password' => 'password123',
        'password' => 'newpassword123',
    ])->assertOk();

    expect(Hash::check('newpassword123', $this->admin->fresh()->password))->toBeTrue();

    $this->actingAs($this->admin)->postJson('/api/logout')
        ->assertOk();
});
