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

it('lists cities in code order with province data and pagination', function () {
    $province = Province::factory()->create();

    foreach (range(1, 11) as $number) {
        City::factory()->for($province)->create([
            'code' => sprintf('C%02d', $number),
            'name' => "City {$number}",
        ]);
    }

    $this->getJson('/api/cities')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('data.0.code', 'C01')
        ->assertJsonPath('data.0.province.name', $province->name)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 11);
});

it('lists only cities belonging to the requested province', function () {
    $province = Province::factory()->create();
    $otherProvince = Province::factory()->create();
    City::factory()->for($province)->create(['code' => 'C001']);
    City::factory()->for($otherProvince)->create(['code' => 'C002']);

    $this->getJson("/api/provinces/{$province->id}/cities")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'C001');
});

it('shows city details with the province and returns not found for missing records', function () {
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create();

    $this->getJson("/api/cities/{$city->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $city->id)
        ->assertJsonPath('data.province.id', $province->id);

    $this->getJson('/api/cities/99999')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data not found.']);
});

it('creates a city with a created response and persists its data', function () {
    $province = Province::factory()->create();

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'C100',
        'name' => 'New City',
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'New City')
        ->assertJsonPath('data.province.id', $province->id);

    $this->assertDatabaseHas('cities', [
        'province_id' => $province->id,
        'code' => 'C100',
        'name' => 'New City',
        'deleted_at' => null,
    ]);
});

it('rejects missing city fields, an invalid province, and a duplicate code', function () {
    $province = Province::factory()->create();
    City::factory()->for($province)->create(['code' => 'C200']);

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'C201',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);

    $this->postJson('/api/cities', [
        'province_id' => 99999,
        'code' => 'C202',
        'name' => 'Invalid Province City',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province_id']);

    $deletedProvince = Province::factory()->create();
    $deletedProvince->delete();

    $this->postJson('/api/cities', [
        'province_id' => $deletedProvince->id,
        'code' => 'C203',
        'name' => 'Deleted Province City',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province_id']);

    $this->postJson('/api/cities', [
        'province_id' => $province->id,
        'code' => 'C200',
        'name' => 'Duplicate Code City',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code']);
});

it('requires complete data for PUT and allows partial PATCH updates', function () {
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create([
        'code' => 'C300',
        'name' => 'Original City',
    ]);

    $this->putJson("/api/cities/{$city->id}", ['name' => 'Incomplete Update'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['province_id', 'code']);

    $this->patchJson("/api/cities/{$city->id}", ['name' => 'Updated City'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Updated City')
        ->assertJsonPath('data.code', 'C300')
        ->assertJsonPath('data.province_id', $province->id);

    $this->putJson("/api/cities/{$city->id}", [
        'province_id' => $province->id,
        'code' => 'C301',
        'name' => 'Replaced City',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'C301')
        ->assertJsonPath('data.name', 'Replaced City');
});

it('soft deletes a city and prevents deleting a city with districts', function () {
    $province = Province::factory()->create();
    $city = City::factory()->for($province)->create(['code' => 'C400']);

    $this->deleteJson("/api/cities/{$city->id}")
        ->assertNoContent();

    $this->assertSoftDeleted('cities', ['id' => $city->id]);

    $cityWithDistricts = City::factory()->for($province)->create(['code' => 'C401']);
    District::factory()->for($cityWithDistricts)->create(['code' => 'D401']);

    $this->deleteJson("/api/cities/{$cityWithDistricts->id}")
        ->assertConflict()
        ->assertExactJson(['message' => 'City still has districts.']);

    expect($cityWithDistricts->fresh()->deleted_at)->toBeNull();
});
