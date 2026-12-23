<?php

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

it('lists provinces with ten records per page', function () {
    foreach (range(1, 11) as $number) {
        Province::create([
            'code' => sprintf('P%02d', $number),
            'name' => "Province {$number}",
        ]);
    }

    $this->getJson('/api/provinces')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 11);
});

it('returns a JSON validation error when the province name is missing', function () {
    $this->post('/api/provinces', ['code' => 'NTB'])
        ->assertUnprocessable()
        ->assertExactJson([
            'message' => 'The name field is required.',
            'errors' => [
                'name' => ['The name field is required.'],
            ],
        ]);
});

it('shows a province using the API resource shape', function () {
    $province = Province::create([
        'code' => 'NTB',
        'name' => 'Nusa Tenggara Barat',
    ]);

    $this->getJson("/api/provinces/{$province->id}")
        ->assertOk()
        ->assertJsonPath('data.code', 'NTB')
        ->assertJsonPath('data.name', 'Nusa Tenggara Barat')
        ->assertJsonStructure([
            'data' => ['id', 'code', 'name', 'created_at', 'updated_at'],
        ]);
});

it('returns distinct JSON messages for missing provinces and endpoints', function () {
    $this->getJson('/api/provinces/999')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Data not found.']);

    $this->getJson('/api/tes')
        ->assertNotFound()
        ->assertExactJson(['message' => 'Endpoint not found.']);
});

it('prevents deleting a province that still has cities', function () {
    $province = Province::factory()->create();
    $province->cities()->create([
        'code' => 'P001',
        'name' => 'Protected City',
    ]);

    $this->deleteJson("/api/provinces/{$province->id}")
        ->assertConflict()
        ->assertExactJson(['message' => 'Province still has cities.']);

    expect($province->fresh()->deleted_at)->toBeNull();
});
