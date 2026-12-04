<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\MonthlyAttendanceFinalized;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::create('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('can finalize the month when every working day is accounted for', function () {
    $user = $this -> user;
    $employee = Employee::factory()->create();
    for ($day = 1; $day <= 31; $day++) {
        $date = Carbon::create(2026, 10, $day);
        if ($date->isWeekend() || in_array($day, [1, 2], true)) {
            continue;
        }
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => $date->toDateString(),
            'in_time' => '09:00',
            'out_time' => '17:00',
        ]);
    }
    Holiday::factory()->create(['date' => '2026-10-01']);
    Leave::factory()->create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-02',
        'end_date' => '2026-10-02',
        'status' => 'approved',
    ]);
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($this->user)->postJson(route('attendance.finalize-month'), $payload);

    $response->assertRedirect();
    $this->assertDatabaseHas(MonthlyAttendanceFinalized::class, [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]);
});

test('cannot finalize the month when a working day is not accounted for', function () {
    $user =$this->user;
    $employee = Employee::factory()->create();
    for ($day = 1; $day <= 31; $day++) {
        $date = Carbon::create(2026, 10, $day);
        if ($date->isWeekend() || $day === 30) {
            continue;
        }
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => $date->toDateString(),
            'in_time' => '09:00',
            'out_time' => '17:00',
        ]);
    }

    $response = $this->actingAs($this->user)->from(route('attendance.monthly-report', [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]))->postJson(route('attendance.finalize-month'), [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('month');
    $this->assertDatabaseMissing(MonthlyAttendanceFinalized::class, [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]);
});

test('cannot finalize the same month twice', function () {
    $user = $this->user;
    $employee = Employee::factory()->create();
    for ($day = 1; $day <= 31; $day++) {
        $date = Carbon::create(2026, 10, $day);
        if ($date->isWeekend()) {
            continue;
        }
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => $date->toDateString(),
            'in_time' => '09:00',
            'out_time' => '17:00',
        ]);
    }
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $this->actingAs($this->user)->postJson(route('attendance.finalize-month'), $payload)->assertRedirect();

    $response = $this->actingAs($this->user)->postJson(route('attendance.finalize-month'), $payload);
    $response->assertSessionHasErrors('month');
    $this->assertDatabaseCount(MonthlyAttendanceFinalized::class, 1);
});

test('monthly report shows finalize button with month name when all days are accounted for', function () {
    $employee = Employee::factory()->create();
    for ($day = 1; $day <= 31; $day++) {
        $date = Carbon::create(2026, 10, $day);
        if ($date->isWeekend()) {
            continue;
        }
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => $date->toDateString(),
            'in_time' => '09:00',
            'out_time' => '17:00',
        ]);
    }
    $reportdata = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $response = $this->actingAs($this->user)->get(route('attendance.monthly-report', $reportdata));

    $response->assertOk();
    $response->assertSee('Finalized October Month');
});

test('it shows as not finalized if attendance changes after finalized', function () {
    $employee = Employee::factory()->create();
    for ($day = 1; $day <= 31; $day++) {
        $date = Carbon::create(2026, 10, $day);
        if ($date->isWeekend()) {
            continue;
        }
        Attendance::factory()->create([
            'employee_id' => $employee->id,
            'date' => $date->toDateString(),
            'in_time' => '09:00',
            'out_time' => '17:00',
        ]);
    }
    $payload = [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ];

    $this->actingAs($this->user)->postJson(route('attendance.finalize-month'), $payload);

    $this->assertDatabaseHas(MonthlyAttendanceFinalized::class, [
        'employee_id' => $employee->id,
        'month' => 10,
        'year' => 2026,
    ]);
    $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
    $attendance->update(['in_time' => '10:00']);

    $response = $this->actingAs($this->user)->getJson(route('attendance.monthly-report', $payload));
    $response->assertViewHas('isFinalized', false);
});

test('cannot finalized next month attendance', function () {
    $employee = Employee::factory()->create();
    $nextMonth = now()->addMonth();
    $payload = [
        'employee_id' => $employee->id,
        'month' => $nextMonth->month,
        'year' => $nextMonth->year,
    ];

    $response = $this->actingAs($this->user)->postJson(route('attendance.finalize-month'), $payload);

    $response->assertSessionHasErrors('month');
    $this->assertDatabaseMissing(MonthlyAttendanceFinalized::class, [
        'employee_id' => $employee->id,
        'month' => $nextMonth->month,
        'year' => $nextMonth->year,
    ]);
});
