<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $provinces = [
            ['code' => 'ACEH', 'name' => 'Aceh'],
            ['code' => 'NTB', 'name' => 'Nusa Tenggara Barat'],
            ['code' => 'NTT', 'name' => 'Nusa Tenggara Timur'],
        ];

        foreach ($provinces as $attributes) {
            $province = Province::withTrashed()->updateOrCreate(
                ['code' => $attributes['code']],
                ['name' => $attributes['name']]
            );

            if ($province->trashed()) {
                $province->restore();
            }
        }
    }
}
