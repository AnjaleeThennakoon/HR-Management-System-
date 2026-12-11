<?php

use App\Department\Entities\Models\Department;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');

    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('department  page loads successfully', function () {
    $user = $this->user;
    Department::factory()->count(4)->create();

    $response = $this->actingAs($user)->get('/departments');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('a department can be created', function () {
    $user = $this->user;
    $payload = ['name' => 'HR'];

    $response = $this->actingAs($user)->postJson('/api/departments', $payload);

    $response->assertCreated();
    $this->assertDatabaseCount('departments', 1);
    $this->assertDatabaseHas('departments', [
        'name' => 'HR',
    ]);
});

test('a department can be updated', function () {
    $user = $this->user;
    $department = Department::factory()->create(['name' => 'HR']);

    $response = $this->actingAs($user)->putJson("/api/departments/{$department->id}", [
        'name' => 'Human Resources',
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('departments', [
        'id' => $department->id,
        'name' => 'Human Resources',
    ]);
});

test('a department can be deleted', function () {
    $user = $this->user;
    $department = Department::factory()->create(['name' => 'HR']);
    $this->assertDatabaseHas('departments', ['id' => $department->id]);

    $response = $this->actingAs($user)->deleteJson("/api/departments/{$department->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('departments', [
        'id' => $department->id,
    ]);
});

test('departments can be searched', function () {
    $user = $this->user ?? User::factory()->create();
    Department::factory()->create(['name' => 'Finance']);
    Department::factory()->create(['name' => 'Engineering']);

    $response = $this->actingAs($user)
        ->getJson('/api/departments?search=Finance');

    $response->assertOk()
        ->assertJsonFragment(['name' => 'Finance']);
    $names = collect($response->json('departments.data')
        ?? $response->json('departments')
        ?? $response->json('data')
        ?? $response->json()
    )->pluck('name');
    expect($names)
        ->toContain('Finance')
        ->not->toContain('Engineering');
});

test('department search with wrong name', function () {
    $user = $this->user;
    Department::factory()->create(['name' => 'Finance']);

    $response = $this->actingAs($user)->getJson('/api/departments?search=Hdhudijoej9wb');

    $response->assertOk()
        ->assertJsonMissing(['name' => 'Finance']);
});

test('departments can be paginated', function () {
    $user = $this->user;
    Department::factory()->count(10)->create();

    $response = $this->actingAs($user)->getJson('/api/departments?per_page=5');

    $response->assertOk()
        ->assertJsonCount(5, 'departments.data')
        ->assertJsonPath('departments.total', 10)
        ->assertJsonPath('departments.per_page', 5);
});
