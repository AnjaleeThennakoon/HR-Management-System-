<?php

use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

test('employee can load dashboard spa shell', function () {
    Role::findOrCreate('employee', 'web');

    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get('/dashboard');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});
