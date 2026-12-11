<?php

use App\Holiday\Entities\Models\Holiday;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::findOrCreate('admin', 'web');
    $this->user = User::factory()->create();
    $this->user->assignRole('admin');
});

test('holiday page loads successfully', function () {
    $user = $this->user;

    $response = $this->actingAs($user)->get('/holidays');

    $response->assertOk()
        ->assertSee('<div id="app"></div>', false);
});

test('holiday list returns created holidays', function () {
    $user = $this->user;
    Holiday::factory()->count(10)->create();

    $response = $this->actingAs($user)->getJson('/api/holidays');

    $response->assertOk()
        ->assertJsonCount(10, 'holidays');
});

test('a holiday can be created', function () {
    $user = $this->user;
    $holidayData = [
        'name' => 'New Year',
        'date' => '2024-01-01',
        'type' => 'public',
    ];

    $response = $this->actingAs($user)->postJson('/api/holidays', $holidayData);

    $response->assertCreated();
    $this->assertDatabaseCount('holidays', 1);
    $this->assertDatabaseHas('holidays', [
        'name' => 'New Year',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);
});

test('a holiday can be updated', function () {
    $user = $this->user;
    $holiday = Holiday::factory()->create([
        'name' => 'Old Name',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);
    $updatedData = [
        'name' => 'Updated Name',
        'date' => '2024-12-25',
        'type' => 'public',
    ];

    $response = $this->actingAs($user)->putJson("/api/holidays/{$holiday->id}", $updatedData);

    $response->assertOk();
    $this->assertDatabaseHas('holidays', [
        'id' => $holiday->id,
        'name' => 'Updated Name',
        'date' => '2024-12-25',
        'type' => 'public',
    ]);
});

test('a holiday can be deleted', function () {
    $user = $this->user;
    $holiday = Holiday::factory()->create([
        'name' => 'New Year',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);

    $response = $this->actingAs($user)->deleteJson("/api/holidays/{$holiday->id}");

    $response->assertOk();
    $this->assertDatabaseMissing('holidays', [
        'id' => $holiday->id,
    ]);
});

test('a holiday type must be public or special', function () {
    $user = $this->user;
    Holiday::factory()->create([
        'name' => 'Public Holiday',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);
    Holiday::factory()->create([
        'name' => 'Special Holiday',
        'date' => '2024-01-01',
        'type' => 'special',
    ]);
    $holiday3 = Holiday::factory()->make([
        'name' => 'Invalid Type Holiday',
        'date' => '2024-01-01',
        'type' => 'invalid_type',
    ]);

    $response = $this->actingAs($user)->postJson('/api/holidays', $holiday3->toArray());

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['type']);
    $this->assertDatabaseCount('holidays', 2);
});

test('a holiday name need to be unique', function () {
    $user = $this->user;
    Holiday::factory()->create([
        'name' => 'New Year Holiday',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);
    $newHoliday = Holiday::factory()->make([
        'name' => 'New Year Holiday',
        'date' => '2024-01-01',
        'type' => 'public',
    ]);

    $response = $this->actingAs($user)->postJson('/api/holidays', $newHoliday->toArray());

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
    $this->assertDatabaseCount('holidays', 1);
});
