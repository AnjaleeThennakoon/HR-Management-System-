<?php

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\Entities\Models\AttendanceImport;
use App\Attendance\UseCases\UploadAttendanceInteractor;
use App\Employee\Entities\Models\Employee;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');

    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('attendance page loads successfully', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->get('/attendance');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('an attendance record can be created', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $attendanceData = [
        'date' => '2024-06-01',
        'in_time' => '09:00',
        'out_time' => '17:00',
        'employee_id' => $employee->id,
    ];

    $response = $this->actingAs($user)->postJson('/api/attendance', $attendanceData);

    $response->assertCreated();
    $this->assertDatabaseCount('attendances', 1);
    $this->assertDatabaseHas('attendances', [
        'date' => '2024-06-01',
        'in_time' => '09:00',
        'out_time' => '17:00',
        'employee_id' => $employee->id,
    ]);
});

test('an attendance record can be updated', function () {
    $user = $this->user;
    $attendance = Attendance::factory()->create([
        'employee_id' => Employee::factory()->create()->id,
        'date' => '2024-06-01',
        'in_time' => '09:00',
        'out_time' => '17:00',
    ]);
    $updatedAttendance = [
        'employee_id' => $attendance->employee_id,
        'date' => '2024-06-02',
        'in_time' => '10:00',
        'out_time' => '18:00',
    ];

    $response = $this->actingAs($user)->putJson("/api/attendance/{$attendance->id}", $updatedAttendance);

    $response->assertOk();
    $this->assertDatabaseHas('attendances', [
        'id' => $attendance->id,
        'employee_id' => $attendance->employee_id,
        'date' => '2024-06-02',
        'in_time' => '10:00',
        'out_time' => '18:00',
    ]);
});

test('an attendance record can be deleted', function () {
    $user = $this->user;
    $attendance = Attendance::factory()->create([
        'employee_id' => Employee::factory()->create()->id,
        'date' => '2024-06-01',
        'in_time' => '09:00',
        'out_time' => '17:00',
    ]);

    $response = $this->actingAs($user)->deleteJson("/api/attendance/{$attendance->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('attendances', [
        'id' => $attendance->id,
    ]);
});

test('an attendance in time cannot be after the out time', function () {
    $user = $this->user;
    $payload = Attendance::factory()->make([
        'employee_id' => Employee::factory()->create()->id,
        'date' => '2024-06-01',
        'in_time' => '18:00',
        'out_time' => '17:00',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/attendance', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['in_time']);
    $this->assertDatabaseCount('attendances', 0);
});

test('an attendance time cannot have an invalid format', function () {
    $user = $this->user;
    $payload = Attendance::factory()->make([
        'employee_id' => Employee::factory()->create()->id,
        'date' => '2024-06-01',
        'in_time' => '25:99',
        'out_time' => '17:00',
    ])->toArray();

    $response = $this->actingAs($user)->postJson('/api/attendance', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['in_time']);
    $this->assertDatabaseCount('attendances', 0);
});

test('an employee cannot have two attendances on the same date', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2024-06-01',
        'in_time' => '09:00',
        'out_time' => '17:00',
    ]);
    $duplicateAttendance = [
        'employee_id' => $employee->id,
        'date' => '2024-06-01',
        'in_time' => '10:00',
        'out_time' => '18:00',
    ];

    $response = $this->actingAs($user)->postJson('/api/attendance', $duplicateAttendance);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['employee_id']);
    $this->assertDatabaseCount('attendances', 1);
});

test('CSV with 5 rows imports 5 attendances', function () {
    Storage::fake('local');
    $user = $this->user;
    $employees = Employee::factory()->count(5)->create()->toArray();

    $csvContent = "employee_id,date,in_time,out_time\n";
    foreach ($employees as $employee) {
        $csvContent .= "{$employee['employee_id']},2024-01-01,08:00,17:30\n";
    }

    $file = UploadedFile::fake()->createWithContent('attendance.csv', $csvContent);

    $response = $this->actingAs($user)
        ->post('/api/attendance/upload', ['csv_file' => $file]);

    $response->assertSuccessful();
    $this->assertDatabaseCount('attendances', 5);

    foreach ($employees as $employee) {
        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee['id'],
            'date' => '2024-01-01',
            'in_time' => '08:00:00',
            'out_time' => '17:30:00',
        ]);
    }
});

test('CSV processing reports invalid rows and saves valid ones', function () {
    $employees = Employee::factory()->count(3)->create();
    $csvContent = "employee_id,date,in_time,out_time\n";
    $csvContent .= "{$employees[0]->employee_id},2024-01-01,08:00,17:30\n";
    $csvContent .= "{$employees[1]->employee_id},2024-01-01,08:00\n";
    $csvContent .= "EMP99999,2024-01-01,08:00,17:30\n";
    $csvContent .= "{$employees[2]->employee_id},2024-01-01,08:00,17:30\n";
    $csvContent .= "EMP88888,2024-01-01\n";
    $file = UploadedFile::fake()->createWithContent('attendance.csv', $csvContent);

    $result = app(UploadAttendanceInteractor::class)->execute($file);

    $this->assertDatabaseCount('attendances', 2);
    expect($result['summary'])->toBe('3 of 5 rows failed. 2 imported successfully.')
        ->and($result['rows'][1]['errors'][0])->toContain('Invalid column count')
        ->and($result['rows'][2]['errors'][0])->toContain('does not exist')
        ->and($result['rows'][4]['row_number'])->toBe(6)
        ->and($result['rows'][4]['errors'][0])->toContain('Invalid column count');

    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employees[0]->id,
        'date' => '2024-01-01',
        'in_time' => '08:00:00',
        'out_time' => '17:30:00',
    ]);
    $this->assertDatabaseMissing('attendances', ['employee_id' => $employees[1]->id]);
    $this->assertDatabaseMissing('attendances', ['employee_id' => 99999]);
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employees[2]->id,
        'date' => '2024-01-01',
        'in_time' => '08:00:00',
        'out_time' => '17:30:00',
    ]);
    $this->assertDatabaseMissing('attendances', ['employee_id' => 88888]);
});

test('CSV with duplicate attendance shows error', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2024-01-01',
    ]);
    $csvContent = "employee_id,date,in_time,out_time\n";
    $csvContent .= "{$employee->employee_id},2024-01-01,08:00,17:30\n";
    $file = UploadedFile::fake()->createWithContent('attendance.csv', $csvContent);

    $response = $this->actingAs($user)
        ->post('/api/attendance/upload', ['csv_file' => $file]);

    $response->assertSuccessful();
    $this->assertDatabaseCount('attendances', 1);

    $importId = $response->json('attendance_import_id') ?? session('attendance_import_id');
    if ($importId) {
        $attendanceImport = AttendanceImport::query()->findOrFail($importId);
        expect($attendanceImport->status)->toBe('completed')
            ->and($attendanceImport->rows[0]['status'])->toBe('fail')
            ->and($attendanceImport->rows[0]['errors'][0])->toContain('already exists');
    }
});

test('non-CSV file is rejected', function () {
    $user = $this->user;
    $file = UploadedFile::fake()->create('attendance.txt', 100);

    $response = $this->actingAs($user)
        ->postJson('/api/attendance/upload', ['csv_file' => $file]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['csv_file']);
});

test('CSV import shows summary with row details', function () {
    $user = $this->user;
    $employees = Employee::factory()->count(2)->create();
    $csvContent = "employee_id,date,in_time,out_time\n";
    $csvContent .= "{$employees[0]->employee_id},2024-01-01,08:00,17:30\n";
    $csvContent .= "INVALID,2024-01-01,08:00,17:30\n";
    $file = UploadedFile::fake()->createWithContent('attendance.csv', $csvContent);

    $response = $this->actingAs($user)
        ->post('/api/attendance/upload', ['csv_file' => $file]);

    $response->assertSuccessful();
    $importId = $response->json('attendance_import_id') ?? session('attendance_import_id');
    $attendanceImport = AttendanceImport::query()->findOrFail($importId);

    expect($attendanceImport->status)->toBe('completed')
        ->and($attendanceImport->summary)->toBe('1 of 2 rows failed. 1 imported successfully.');

    $importRows = $attendanceImport->rows;
    expect($importRows)->toHaveCount(2)
        ->and($importRows[0]['row_number'])->toBe(2)
        ->and($importRows[0]['employee_id'])->toBe($employees[0]->employee_id)
        ->and($importRows[0]['status'])->toBe('success')
        ->and($importRows[0]['errors'])->toBeEmpty()
        ->and($importRows[1]['row_number'])->toBe(3)
        ->and($importRows[1]['employee_id'])->toBe('INVALID')
        ->and($importRows[1]['status'])->toBe('fail')
        ->and($importRows[1]['errors'][0])->toContain('does not exist');
});

test('CSV with duplicate rows show error', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $csvContent = "employee_id,date,in_time,out_time\n";
    $csvContent .= "{$employee->employee_id},2026-10-07,08:30,17:30\n";
    $csvContent .= "{$employee->employee_id},2026-10-07,08:30,17:30\n";
    $file = UploadedFile::fake()->createWithContent('attendance.csv', $csvContent);

    $response = $this->actingAs($user)
        ->post('/api/attendance/upload', ['csv_file' => $file]);

    $response->assertSuccessful();
    $this->assertDatabaseCount('attendances', 1);

    $importId = $response->json('attendance_import_id') ?? session('attendance_import_id');
    $attendanceImport = AttendanceImport::query()->findOrFail($importId);
    $duplicateRowErrors = $attendanceImport->rows[1]['errors'];

    expect($attendanceImport->status)->toBe('completed')
        ->and($attendanceImport->rows[1]['row_number'])->toBe(3)
        ->and($duplicateRowErrors[0])->toContain('already exists')
        ->and($duplicateRowErrors[0])->not->toContain('SQLSTATE')
        ->and($duplicateRowErrors[0])->not->toContain('Integrity constraint violation');
});

test('attendance cannot be created for a nonexistent employee', function () {
    $user = $this->user;
    $attendanceData = [
        'employee_id' => 999999,
        'date' => '2026-10-15',
        'in_time' => '08:00',
        'out_time' => '17:00',
    ];

    $response = $this->actingAs($user)
        ->postJson('/api/attendance', $attendanceData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['employee_id']);
    $this->assertDatabaseCount('attendances', 0);
});

test('attendance cannot be created with an invalid date', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $attendanceData = [
        'employee_id' => $employee->id,
        'date' => 'invalid-date',
        'in_time' => '08:00',
        'out_time' => '17:00',
    ];

    $response = $this->actingAs($user)->postJson('/api/attendance', $attendanceData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['date']);
    $this->assertDatabaseCount('attendances', 0);
});

test('attendance cannot be updated to a duplicate employee and date', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '08:00',
        'out_time' => '17:00',
    ]);
    $attendanceToUpdate = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-16',
        'in_time' => '09:00',
        'out_time' => '18:00',
    ]);
    $attendanceData = [
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '09:00',
        'out_time' => '18:00',
    ];

    $response = $this->actingAs($user)->putJson("/api/attendance/{$attendanceToUpdate->id}", $attendanceData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['employee_id']);
    $this->assertDatabaseHas('attendances', [
        'id' => $attendanceToUpdate->id,
        'date' => '2026-10-16',
    ]);
    $this->assertDatabaseCount('attendances', 2);
});

test('saving attendance from the report page updates existing records', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '08:00:00',
        'out_time' => null,
    ]);
    $employeeData = [
        '_method' => 'PUT',
        'employee_id' => $employee->id,
        'date' => '2026-10-15',
        'in_time' => '08:00',
        'out_time' => '17:00',
    ];

    $response = $this->actingAs($user)->postJson("/api/attendance/{$attendance->id}", $employeeData);

    $response->assertOk();
    $this->assertDatabaseHas('attendances', [
        'id' => $attendance->id,
        'out_time' => '17:00:00',
    ]);
});

test('attendance cannot be marked for a future date', function () {
    $this->travelTo('2026-11-02 09:00:00');
    $user = $this->user;
    $employee = Employee::factory()->create();
    $attendanceData = [
        'employee_id' => $employee->id,
        'date' => now()->addDay()->toDateString(),
        'in_time' => '08:00',
        'out_time' => '17:00',
    ];

    $response = $this->actingAs($user)
        ->postJson('/api/attendance', $attendanceData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'date' => 'Attendance cannot be marked for a future date.',
        ]);
    $this->assertDatabaseCount('attendances', 0);
});
