<?php

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $admin = User::factory()->create();
    $admin->role = 'admin';
    $admin->save();

    $this->withToken(auth('api')->login($admin));
});

it('lists districts in code order with city data and pagination', function () {
    $city = City::factory()->create();

    foreach (range(1, 11) as $number) {
        District::factory()->for($city)->create([
            'code' => sprintf('D%02d', $number),
            'name' => "District {$number}",
        ]);
    }

    $this->getJson('/api/districts')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.code', 'D01')
        ->assertJsonPath('data.0.city.id', $city->id)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 11);
});

it('lists only districts belonging to the requested city', function () {
    $city = City::factory()->create();
    $otherCity = City::factory()->create();
    District::factory()->for($city)->create(['code' => 'D101']);
    District::factory()->for($otherCity)->create(['code' => 'D102']);

    $this->getJson("/api/cities/{$city->id}/districts")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'D101');
});

it('shows district details with its city and province', function () {
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create();
    $district = District::factory()->for($city)->create();

    $this->getJson("/api/districts/{$district->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $district->id)
        ->assertJsonPath('data.city.id', $city->id)
        ->assertJsonPath('data.city.province.id', $province->id);

    $this->getJson('/api/districts/99999')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data not found.']);
});

it('creates a district and validates required fields and unique codes', function () {
    $city = City::factory()->create();

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'D201',
        'name' => 'New District',
    ])
        ->assertCreated()
        ->assertJsonPath('data.city_id', $city->id)
        ->assertJsonPath('data.name', 'New District');

    $this->assertDatabaseHas('districts', [
        'city_id' => $city->id,
        'code' => 'D201',
        'name' => 'New District',
        'deleted_at' => null,
    ]);

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'D202',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $deletedCity = City::factory()->create();
    $deletedCity->delete();

    $this->postJson('/api/districts', [
        'city_id' => $deletedCity->id,
        'code' => 'D203',
        'name' => 'Deleted City District',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['city_id']);

    $this->postJson('/api/districts', [
        'city_id' => $city->id,
        'code' => 'D201',
        'name' => 'Duplicate District',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});

it('requires complete data for PUT and allows partial PATCH updates', function () {
    $city = City::factory()->create();
    $district = District::factory()->for($city)->create([
        'code' => 'D301',
        'name' => 'Original District',
    ]);

    $this->putJson("/api/districts/{$district->id}", ['name' => 'Incomplete Update'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['city_id', 'code']);

    $this->patchJson("/api/districts/{$district->id}", ['name' => 'Updated District'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Updated District')
        ->assertJsonPath('data.code', 'D301')
        ->assertJsonPath('data.city_id', $city->id);

    $this->putJson("/api/districts/{$district->id}", [
        'city_id' => $city->id,
        'code' => 'D302',
        'name' => 'Replaced District',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'D302')
        ->assertJsonPath('data.name', 'Replaced District');
});

it('soft deletes districts', function () {
    $city = City::factory()->create();
    $district = District::factory()->for($city)->create();

    $this->deleteJson("/api/districts/{$district->id}")
        ->assertNoContent();

    $this->assertSoftDeleted('districts', ['id' => $district->id]);
});

it('seeds the NIM province with cities and at least two districts per city', function () {
    $this->seed();

    $aceh = Province::where('code', 'ACEH')->firstOrFail();

    expect($aceh->id)->toBe(1)
        ->and($aceh->cities()->count())->toBe(23)
        ->and($aceh->cities()->withCount('districts')->get()->sum('districts_count'))->toBe(46);

    $this->assertDatabaseHas('cities', [
        'code' => '11.01',
        'name' => 'Kabupaten Aceh Selatan',
    ]);

    $this->assertDatabaseHas('districts', [
        'code' => '11.01.01',
        'name' => 'Bakongan',
    ]);

    foreach ($aceh->cities()->withCount('districts')->get() as $city) {
        expect($city->districts_count)->toBeGreaterThanOrEqual(2);
    }
});
