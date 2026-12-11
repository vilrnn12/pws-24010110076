<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        City::query()
            ->orderBy('code')
            ->each(function (City $city): void {
                foreach ([1, 2] as $number) {
                    $district = District::withTrashed()->updateOrCreate(
                        ['code' => $city->code.$number],
                        [
                            'city_id' => $city->id,
                            'name' => "Kecamatan {$number} - {$city->name}",
                        ]
                    );

                    if ($district->trashed()) {
                        $district->restore();
                    }
                }
            });
    }
}
