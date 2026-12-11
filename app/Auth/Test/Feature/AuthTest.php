<?php

use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    Role::findOrCreate('employee', 'web');
});

test('guest request to dashboard responds with 200', function () {
    $response = $this->get('/dashboard');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('guest can load the dashboard page', function () {
    $response = $this->get('/dashboard');

    $response->assertOk();
});

test('admin can login and redirect to home', function () {
    $admin = User::factory()->create([
        'email' => 'admin@hr.com',
        'password' => bcrypt('password123'),
    ]);
    $admin->assignRole('admin');

    $response = $this->post('/login', [
        'email' => 'admin@hr.com',
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect('/home');
});

test('admin can access admin dashboard', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('admin with legacy role can access admin dashboard and routes', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('<div id="app"></div>', false);

    $this->actingAs($admin)
        ->get('/departments')
        ->assertOk();
});

test('employee dashboard path returns ok response', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->get('/employee/dashboard');

    $response->assertOk();
});

test('employee can login and redirect to home', function () {
    $employee = User::factory()->create([
        'email' => 'employee@hr.com',
        'password' => bcrypt('password123'),
    ]);
    $employee->assignRole('employee');

    $response = $this->post('/login', [
        'email' => 'employee@hr.com',
        'password' => 'password123',
    ]);

    $this->assertAuthenticatedAs($employee);
    $response->assertRedirect('/home');
});

test('employee can access the dashboard', function () {
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get('/dashboard');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('employee can access the dashboard without a role-specific redirect', function () {
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $response = $this->actingAs($employee)->get('/dashboard');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('employee with legacy role can access dashboard and departments route', function () {
    $employee = User::factory()->create(['role' => 'employee']);

    $this->actingAs($employee)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('<div id="app"></div>', false);

    $this->actingAs($employee)
        ->get('/departments')
        ->assertOk();
});

test('authenticated user can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
