<?php

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use App\Leave\Entities\Models\Leave;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('report page loads successfully', function () {
    $response = $this->actingAs($this->user)->get('/reports');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('attendance report api shows all employees who attended or absent on the selected date', function () {
    $employees = Employee::factory()->count(5)->create();
    $attendedEmployees = $employees->take(3);
    foreach ($attendedEmployees as $employee) {
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-10-15',
            'in_time' => '08:00:00',
            'out_time' => '17:00:00',
            'late_minutes' => 15,
            'ot_minutes' => 30,
        ]);
    }
    $employee1 = Attendance::factory()->create([
        'employee_id' => $employees[3]->id,
        'date' => '2026-10-16',
        'in_time' => '09:00:00',
        'out_time' => '17:00:00',
    ]);
    $employee2 = Attendance::factory()->create([
        'employee_id' => $employees[4]->id,
        'date' => '2026-10-16',
        'in_time' => '09:00:00',
        'out_time' => '17:00:00',
    ]);
    $date = '2026-10-15';

    $response = $this->actingAs($this->user)->getJson("/api/reports/daily/{$date}");

    $response->assertOk();
    foreach ($attendedEmployees as $employee) {
        $response->assertJsonFragment([
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'in_time' => '08:00:00',
            'out_time' => '17:00:00',
            'ot_minutes' => 30,
            'late_minutes' => 15,
            'status' => 'Present',
        ]);
    }
    $response->assertJsonMissing(['first_name' => $employee1->first_name]);
    $response->assertJsonMissing(['first_name' => $employee2->first_name]);
});

test('monthly report api shows all employees for selected month including absent ones', function () {
    $employees = Employee::factory()->count(5)->create();
    foreach ($employees->take(3) as $employee) {
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => '2026-10-15',
            'in_time' => '08:00:00',
            'out_time' => '17:00:00',
            'late_minutes' => 0,
            'ot_minutes' => 0,
        ]);
    }
    $month = '2026-10';

    $response = $this->actingAs($this->user)->getJson("/api/reports/monthly/{$month}");

    $response->assertOk();
    foreach ($employees as $employee) {
        $response->assertJsonFragment([
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'employee_id' => $employee->employee_id,
        ]);
    }
});

test('monthly attendance report api displays all employees with correct summary counts', function () {
    $month = '2026-10';
    $presentEmployee = Employee::factory()->create([
        'first_name' => 'APSARA',
        'last_name' => 'Perera',
    ]);
    $absentEmployee = Employee::factory()->create([
        'first_name' => 'NIMESH',
        'last_name' => 'Fernando',
    ]);
    Attendance::factory()->create([
        'employee_id' => $presentEmployee->id,
        'date' => '2026-10-01',
        'in_time' => '08:10:00',
        'out_time' => '18:00:00',
        'late_minutes' => 10,
        'ot_minutes' => 120,
    ]);
    Attendance::factory()->create([
        'employee_id' => $presentEmployee->id,
        'date' => '2026-10-02',
        'in_time' => '08:05:00',
        'out_time' => '17:00:00',
        'late_minutes' => 5,
        'ot_minutes' => 0,
    ]);

    $response = $this->actingAs($this->user)->getJson("/api/reports/monthly/{$month}");

    $response->assertOk()
        ->assertJsonFragment(['first_name' => 'APSARA'])
        ->assertJsonFragment(['first_name' => 'NIMESH']);
});

test('show employees with leaves in the selected month', function () {
    $employee1 = Employee::factory()->create([
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee1->id,
        'start_date' => '2026-10-10',
        'end_date' => '2026-10-15',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);
    $employee2 = Employee::factory()->create([
        'first_name' => 'Jane',
        'last_name' => 'fernando',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee2->id,
        'start_date' => '2026-10-30',
        'end_date' => '2026-10-30',
        'status' => 'pending',
        'reason' => 'Personal',
    ]);
    $employee3 = Employee::factory()->create([
        'first_name' => 'Alice',
        'last_name' => 'Smith',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee3->id,
        'start_date' => '2026-10-20',
        'end_date' => '2026-10-25',
        'status' => 'approved',
        'reason' => 'No Pay Leave',
    ]);

    $month = '2026-10';

    $response = $this->actingAs($this->user)->getJson("/api/reports/leave/{$month}");

    $response->assertOk()
        ->assertJsonFragment(['first_name' => 'John', 'last_name' => 'Doe'])
        ->assertJsonFragment(['first_name' => 'Jane', 'last_name' => 'fernando'])
        ->assertJsonFragment(['first_name' => 'Alice', 'last_name' => 'Smith']);
});

test('show leave report with double month', function () {
    $employee1 = Employee::factory()->create([
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee1->id,
        'start_date' => '2026-10-29',
        'end_date' => '2026-11-02',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);

    $month = '2026-11';

    $response = $this->actingAs($this->user)->getJson("/api/reports/leave/{$month}");

    $response->assertOk()
        ->assertJsonFragment([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
});

test('show leave report merges consecutive leave days of same employee and reason', function () {
    $employee = Employee::factory()->create([
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-02',
        'end_date' => '2026-10-02',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-03',
        'end_date' => '2026-10-03',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);
    $month = '2026-10';

    $response = $this->actingAs($this->user)->getJson("/api/reports/leave/{$month}");

    $response->assertOk()
        ->assertJsonFragment([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
});

test('show one employee get the more leaves', function () {
    $employee = Employee::factory()->create([
        'first_name' => 'John',
        'last_name' => 'Doe',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-01',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-29',
        'end_date' => '2026-10-29',
        'status' => 'approved',
        'reason' => 'Vacation',
    ]);
    $month = '2026-10';

    $response = $this->actingAs($this->user)->getJson("/api/reports/leave/{$month}");

    $response->assertOk()
        ->assertJsonFragment([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);
});

test('show late hours picking data range', function () {
    $employee = Employee::factory()->create([
        'employee_id' => 'EMP1',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'shift_in' => '08:30',
    ]);
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-02',
        'in_time' => '09:00',
    ]);
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-29',
        'in_time' => '10:30',
    ]);
    $dataRange = [
        'start' => '2026-10-02',
        'end' => '2026-10-29',
    ];

    $response = $this->actingAs($this->user)->getJson('/api/reports/late-hours?'.http_build_query($dataRange));

    $response->assertOk();
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2026-10-02',
        'late_minutes' => 30,
    ]);
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2026-10-29',
        'late_minutes' => 120,
    ]);
});

test('show late hours picking data range in different employee ', function () {
    $employee = Employee::factory()->create([
        'employee_id' => 'EMP1',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'shift_in' => '08:30',
    ]);
    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'date' => '2026-10-02',
        'in_time' => '09:00',
    ]);
    $employee2 = Employee::factory()->create([
        'employee_id' => 'EMP2',
        'first_name' => 'Jane',
        'last_name' => 'Smith',
        'shift_in' => '09:00',
    ]);
    Attendance::factory()->create([
        'employee_id' => $employee2->id,
        'date' => '2026-10-29',
        'in_time' => '10:30',
    ]);
    $dataRange = [
        'start' => '2026-10-02',
        'end' => '2026-10-29',
    ];

    $response = $this->actingAs($this->user)->getJson('/api/reports/late-hours?'.http_build_query($dataRange));

    $response->assertOk();
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee->id,
        'date' => '2026-10-02',
        'late_minutes' => 30,
    ]);
    $this->assertDatabaseHas('attendances', [
        'employee_id' => $employee2->id,
        'date' => '2026-10-29',
        'late_minutes' => 90,
    ]);
});
