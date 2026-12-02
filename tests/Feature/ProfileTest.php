<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::create(['name' => 'admin']);
    Role::create(['name' => 'employee']);
});

test('admin can open the profile from the account section', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)
        ->get(route('admin.profile'))
        ->assertOk()
        ->assertSee('Manage your  account and password.')
        ->assertSee('Change Password')
        ->assertSee(route('admin.profile'));
});

test('employee can open the available profile page from the account section', function () {
    $employee = User::factory()->create();
    $employee->assignRole('employee');

    $this->actingAs($employee)
        ->get(route('admin.profile'))
        ->assertOk()
        ->assertSee('Change Password')
        ->assertSee(route('admin.profile'));
});

test('the available profile page can be opened by either application role', function (string $role) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->get(route('admin.profile'))
        ->assertOk();
})->with([
    'employee' => ['employee'],
    'admin' => ['admin'],
]);

test('users can change their password from the available profile page', function (string $role) {
    $user = User::factory()->create([
        'password' => 'old-password-123',
    ]);
    $user->assignRole($role);

    $this->actingAs($user)
        ->from(route('admin.profile'))
        ->put(route('users.update', $user->id), [
            'name' => $user->name,
            'email' => $user->email,
            'current_password' => 'old-password-123',
            'password' => 'new-password-123',
        ])
        ->assertRedirect(route('admin.profile'))
        ->assertSessionHas('success', 'Employee account updated successfully.');

    $user->refresh();
    expect(Hash::check('new-password-123', $user->password))->toBeTrue();
})->with([
    'admin' => ['admin'],
    'employee' => ['employee'],
]);
