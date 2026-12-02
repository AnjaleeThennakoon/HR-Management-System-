<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('employee dashboard shows shared modules and hides admin-only modules', function () {
    Role::create(['name' => 'employee']);

    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get(route('dashboard'));

    $response->assertOk()
        ->assertSee(route('attendance.index'))
        ->assertSee(route('leaves.index'))
        ->assertDontSee(route('employees.index'))
        ->assertDontSee(route('departments.index'))
        ->assertDontSee(route('designations.index'))
        ->assertDontSee(route('report.index'));
});
