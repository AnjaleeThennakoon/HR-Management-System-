<?php

use App\Attendance\Entities\Models\AttendanceImport;
use App\Attendance\UseCases\UploadAttendanceInteractor;
use App\Employee\Entities\Models\Employee;
use App\Jobs\ProcessAttendanceCsv;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('employee', 'web');
});

test('queued CSV processing reads files from the local disk root', function () {
    Storage::fake('local');
    $owner = Employee::factory()->create();
    $employee = Employee::factory()->create();
    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $owner->id,
        'file_path' => 'temp/attendance.csv',
    ]);
    Storage::disk('local')->put(
        $attendanceImport->file_path,
        "employee_id,date,in_time,out_time\n{$employee->employee_id},2024-01-01,08:00,17:30\n"
    );

    $job = new ProcessAttendanceCsv($attendanceImport->id, $attendanceImport->file_path, $owner->id);
    $job->handle(app(UploadAttendanceInteractor::class));

    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2024-01-01',
        'in_time' => '08:00:00',
        'out_time' => '17:30:00',
    ]);
    $this->assertDatabaseHas('attendance_imports', [
        'id' => $attendanceImport->id,
        'status' => 'completed',
        'summary' => '0 of 1 rows failed. 1 imported successfully.',
    ]);
    Storage::disk('local')->assertMissing($attendanceImport->file_path);
});

test('queued CSV processing logs invalid rows without failing the job', function () {
    Storage::fake('local');
    $owner = Employee::factory()->create();
    $employee = Employee::factory()->create();
    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $owner->id,
        'file_path' => 'temp/invalid.csv',
    ]);

    Storage::disk('local')->put(
        $attendanceImport->file_path,
        "employee_id,date,in_time,out_time\n".
        "{$employee->employee_id},2024-01-01,08:00,17:30\n".
        "INVALID_EMP,2024-01-01,08:00,17:30\n"
    );

    $job = new ProcessAttendanceCsv($attendanceImport->id, $attendanceImport->file_path, $owner->id);

    Log::shouldReceive('warning')
        ->once()
        ->with(
            'Attendance CSV import completed with invalid rows.',
            Mockery::on(fn (array $context): bool => $context['employee_id'] === $owner->id
                && isset($context['errors']['row_3']))
        );

    $job->handle(app(UploadAttendanceInteractor::class));

    $this->assertDatabaseCount('attendances', 1);
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2024-01-01',
    ]);
    $this->assertDatabaseHas('attendance_imports', [
        'id' => $attendanceImport->id,
        'status' => 'completed',
        'summary' => '1 of 2 rows failed. 1 imported successfully.',
    ]);
    expect($attendanceImport->fresh()->rows[1]['errors'][0])
        ->toContain('does not exist');
});

test('attendance upload queues import and dispatches its job', function () {
    Storage::fake('local');
    Queue::fake([ProcessAttendanceCsv::class]);
    Role::findOrCreate('admin', 'web');
    $employee = Employee::factory()->create();
    $user = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'admin',
    ]);
    $user->assignRole('admin');
    $file = UploadedFile::fake()->createWithContent(
        'attendance.csv',
        "employee_id,date,in_time,out_time\n"
    );

    $response = $this->actingAs($user)
        ->postJson('/api/attendance/upload', [
            'csv_file' => $file,
        ]);
    $response->assertSuccessful();
    $attendanceImport = AttendanceImport::query()->firstOrFail();
    $this->assertDatabaseHas('attendance_imports', [
        'id' => $attendanceImport->id,
        'employee_id' => $employee->id,
        'status' => 'queued',
    ]);
    Queue::assertPushed(
        ProcessAttendanceCsv::class,
        fn (ProcessAttendanceCsv $job): bool => $job->attendanceImportId === $attendanceImport->id
            && $job->filePath === $attendanceImport->file_path
    );
});

test('only the owner can check an attendance import status', function () {
    Role::findOrCreate('employee', 'web');

    $owner = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();

    $ownerUser = User::factory()->create([
        'employee_id' => $owner->employee_id,
        'role' => 'employee',
    ]);
    $ownerUser->assignRole('employee');

    $otherEmployeeUser = User::factory()->create([
        'employee_id' => $otherEmployee->employee_id,
        'role' => 'employee',
    ]);
    $otherEmployeeUser->assignRole('employee');

    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $owner->id,
        'file_path' => 'temp/private.csv',
        'status' => 'queued',
    ]);

    $this->actingAs($ownerUser)
        ->getJson("/api/attendance/imports/{$attendanceImport->id}/status")
        ->assertOk()
        ->assertJsonPath('status', 'queued');

    $this->actingAs($otherEmployeeUser)
        ->getJson("/api/attendance/imports/{$attendanceImport->id}/status")
        ->assertNotFound();
});

test('attendance page loads successfully', function () {
    $user = User::factory()->create();
    $user->assignRole('employee');

    $this->actingAs($user)
        ->get('/attendance')
        ->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('failed attendance imports return a useful status message', function () {
    Role::findOrCreate('employee', 'web');
    $employee = Employee::factory()->create();
    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $employee->id,
        'file_path' => 'temp/missing.csv',
        'status' => 'failed',
        'error_message' => 'CSV processing failed. Please check the file and try again.',
    ]);
    $account = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'employee',
    ]);
    $account->assignRole('employee');

    $this->actingAs($account)
        ->getJson("/api/attendance/imports/{$attendanceImport->id}/status")
        ->assertOk()
        ->assertJsonPath('status', 'failed')
        ->assertJsonPath('error_message', 'CSV processing failed. Please check the file and try again.');
});

test('completed imports return row errors', function () {
    Role::findOrCreate('employee', 'web');
    $employee = Employee::factory()->create();
    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $employee->id,
        'file_path' => 'temp/invalid.csv',
        'status' => 'completed',
        'summary' => '1 of 1 rows failed. 0 imported successfully.',
        'rows' => [
            [
                'row_number' => 2,
                'employee_id' => 'EMP99999',
                'status' => 'fail',
                'errors' => ['Employee ID does not exist.'],
            ],
        ],
    ]);
    $account = User::factory()->create([
        'employee_id' => $employee->employee_id,
        'role' => 'employee',
    ]);
    $account->assignRole('employee');

    $this->actingAs($account)
        ->getJson("/api/attendance/imports/{$attendanceImport->id}/status")
        ->assertOk()
        ->assertJsonPath('rows.0.errors.0', 'Employee ID does not exist.');
});

test('CSV file validation returns 422 when file is missing', function () {
    $user = User::factory()->create();
    $user->assignRole('employee');

    $this->actingAs($user)
        ->postJson('/api/attendance/upload', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['csv_file']);
});

test('permanently failed CSV jobs update their import status', function () {
    $user = Employee::factory()->create();
    $attendanceImport = AttendanceImport::query()->create([
        'employee_id' => $user->id,
        'file_path' => 'temp/missing.csv',
    ]);
    $job = new ProcessAttendanceCsv($attendanceImport->id, $attendanceImport->file_path, $user->id);

    $job->failed(new RuntimeException('File missing.'));

    $this->assertDatabaseHas('attendance_imports', [
        'id' => $attendanceImport->id,
        'status' => 'failed',
        'error_message' => 'CSV processing failed. Please check the file and try again.',
    ]);
});

test('uploaded CSV rows are imported successfully', function () {
    Storage::fake('local');
    Config::set('queue.default', 'sync');
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('employee', 'web');
    $uploader = Employee::factory()->create();
    $account = User::factory()->create([
        'employee_id' => $uploader->employee_id,
        'role' => 'admin',
    ]);
    $account->assignRole('admin');
    $employee = Employee::factory()->create();
    $fileContent = "employee_id,date,in_time,out_time\n"
        ."{$employee->employee_id},2024-01-01,08:00,17:30\n";
    $file = UploadedFile::fake()->createWithContent('attendance.csv', $fileContent);

    $response = $this->actingAs($account)
        ->postJson('/api/attendance/upload', ['csv_file' => $file]);
    $response->assertSuccessful();
    $attendanceImport = AttendanceImport::query()->firstOrFail();
    $this->assertDatabaseHas('attendance_imports', [
        'id' => $attendanceImport->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2024-01-01',
        'in_time' => '08:00:00',
        'out_time' => '17:30:00',
    ]);
    expect($attendanceImport->fresh()->rows[0]['status'])->toBe('success');
});
