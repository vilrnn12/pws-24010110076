<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeTugas3UserWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    return $user;
}

it('returns 401 for City and District endpoints without or with an invalid token', function () {
    $endpoints = [
        ['GET', '/api/cities'],
        ['GET', '/api/provinces/1/cities'],
        ['GET', '/api/cities/1'],
        ['POST', '/api/cities'],
        ['PUT', '/api/cities/1'],
        ['PATCH', '/api/cities/1'],
        ['DELETE', '/api/cities/1'],
        ['GET', '/api/districts'],
        ['GET', '/api/cities/1/districts'],
        ['GET', '/api/districts/1'],
        ['POST', '/api/districts'],
        ['PUT', '/api/districts/1'],
        ['PATCH', '/api/districts/1'],
        ['DELETE', '/api/districts/1'],
        ['POST', '/api/cities/1/restore'],
        ['POST', '/api/districts/1/restore'],
    ];

    foreach ($endpoints as [$method, $uri]) {
        $this->json($method, $uri)
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    $this->withToken('invalid-token')
        ->getJson('/api/cities')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});

it('allows users to read regions but prevents City and District writes', function () {
    $user = makeTugas3UserWithRole('user');
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create();
    $district = District::factory()->for($city)->create();
    $token = auth('api')->login($user);

    foreach ([
        '/api/cities',
        "/api/provinces/{$province->id}/cities",
        "/api/cities/{$city->id}",
        '/api/districts',
        "/api/cities/{$city->id}/districts",
        "/api/districts/{$district->id}",
    ] as $uri) {
        $this->withToken($token)->getJson($uri)->assertOk();
    }

    $this->withToken($token)
        ->postJson('/api/cities', [
            'province_id' => $province->id,
            'code' => 'USER-CITY',
            'name' => 'Forbidden City',
        ])
        ->assertForbidden()
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $this->withToken($token)
        ->postJson('/api/districts', [
            'city_id' => $city->id,
            'code' => 'USER-DIST',
            'name' => 'Forbidden District',
        ])
        ->assertForbidden()
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $this->assertDatabaseMissing('cities', ['code' => 'USER-CITY']);
    $this->assertDatabaseMissing('districts', ['code' => 'USER-DIST']);
});

it('allows operators to manage regions but not provinces or restores', function () {
    $operator = makeTugas3UserWithRole('operator');
    $province = Province::factory()->create();
    $existingCity = City::factory()->for($province)->create();
    $token = auth('api')->login($operator);

    $cityResponse = $this->withToken($token)->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'OP-CITY',
        'name' => 'Operator City',
    ])->assertCreated();
    $cityId = $cityResponse->json('data.id');

    $this->withToken($token)
        ->deleteJson("/api/cities/{$cityId}")
        ->assertNoContent();

    $this->withToken($token)
        ->postJson("/api/cities/{$cityId}/restore")
        ->assertForbidden()
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $districtResponse = $this->withToken($token)->postJson('/api/districts', [
        'city_id' => $existingCity->id,
        'code' => 'OP-DIST',
        'name' => 'Operator District',
    ])->assertCreated();
    $districtId = $districtResponse->json('data.id');

    $this->withToken($token)
        ->deleteJson("/api/districts/{$districtId}")
        ->assertNoContent();

    $this->withToken($token)
        ->postJson("/api/districts/{$districtId}/restore")
        ->assertForbidden()
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $this->withToken($token)
        ->postJson('/api/provinces', ['code' => 'OP', 'name' => 'Forbidden Province'])
        ->assertForbidden()
        ->assertExactJson(['message' => 'This action is unauthorized.']);

    $this->assertSoftDeleted('cities', ['id' => $cityId]);
    $this->assertSoftDeleted('districts', ['id' => $districtId]);
    $this->assertDatabaseMissing('provinces', ['code' => 'OP']);
});

it('allows admins to restore City and District and returns 404 for active or missing records', function () {
    $admin = makeTugas3UserWithRole('admin');
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create();
    $district = District::factory()->for($city)->create();
    $token = auth('api')->login($admin);

    $city->delete();
    $this->withToken($token)
        ->postJson("/api/cities/{$city->id}/restore")
        ->assertOk()
        ->assertJsonPath('data.id', $city->id)
        ->assertJsonPath('data.province.id', $province->id);
    $this->assertDatabaseHas('cities', ['id' => $city->id, 'deleted_at' => null]);

    $district->delete();
    $this->withToken($token)
        ->postJson("/api/districts/{$district->id}/restore")
        ->assertOk()
        ->assertJsonPath('data.id', $district->id)
        ->assertJsonPath('data.city.id', $city->id);
    $this->assertDatabaseHas('districts', ['id' => $district->id, 'deleted_at' => null]);

    $this->withToken($token)
        ->postJson("/api/cities/{$city->id}/restore")
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data not found.']);

    $this->withToken($token)
        ->postJson('/api/districts/99999/restore')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data not found.']);
});

it('rejects restoring a City or District whose parent is deleted', function () {
    $admin = makeTugas3UserWithRole('admin');
    $province = Province::factory()->create();
    $cityWithDeletedProvince = City::factory()->for($province)->create();
    $cityWithDeletedProvince->delete();
    $province->delete();

    $city = City::factory()->create();
    $district = District::factory()->for($city)->create();
    $district->delete();
    $city->delete();

    $token = auth('api')->login($admin);

    $this->withToken($token)
        ->postJson("/api/cities/{$cityWithDeletedProvince->id}/restore")
        ->assertConflict()
        ->assertExactJson(['message' => 'Province is deleted.']);
    $this->assertSoftDeleted('cities', ['id' => $cityWithDeletedProvince->id]);

    $this->withToken($token)
        ->postJson("/api/districts/{$district->id}/restore")
        ->assertConflict()
        ->assertExactJson(['message' => 'City is deleted.']);
    $this->assertSoftDeleted('districts', ['id' => $district->id]);
});

it('seeds the required role accounts and keeps role out of mass assignment', function () {
    $this->seed();

    $accounts = [
        ['email' => 'admin@example.com', 'password' => 'admin123', 'role' => 'admin'],
        ['email' => 'operator@example.com', 'password' => 'operator123', 'role' => 'operator'],
        ['email' => 'user@example.com', 'password' => 'user123', 'role' => 'user'],
    ];

    foreach ($accounts as $account) {
        $user = User::where('email', $account['email'])->firstOrFail();

        expect($user->role)->toBe($account['role'])
            ->and($user->isFillable('role'))->toBeFalse();

        $this->postJson('/api/auth/login', [
            'email' => $account['email'],
            'password' => $account['password'],
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'bearer');
    }

    expect(User::where('email', 'operator@example.com')->firstOrFail()->isOperator())->toBeTrue();
});
