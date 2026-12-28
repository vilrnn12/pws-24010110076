<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $districtsByCity = [
            '11.01' => [
                ['code' => '11.01.01', 'name' => 'Bakongan'],
                ['code' => '11.01.02', 'name' => 'Kluet Utara'],
            ],
            '11.02' => [
                ['code' => '11.02.01', 'name' => 'Lawe Alas'],
                ['code' => '11.02.02', 'name' => 'Lawe Sigala-Gala'],
            ],
            '11.03' => [
                ['code' => '11.03.01', 'name' => 'Darul Aman'],
                ['code' => '11.03.02', 'name' => 'Julok'],
            ],
            '11.04' => [
                ['code' => '11.04.01', 'name' => 'Linge'],
                ['code' => '11.04.02', 'name' => 'Silih Nara'],
            ],
            '11.05' => [
                ['code' => '11.05.01', 'name' => 'Johan Pahlawan'],
                ['code' => '11.05.02', 'name' => 'Kaway XVI'],
            ],
            '11.06' => [
                ['code' => '11.06.01', 'name' => 'Lhoong'],
                ['code' => '11.06.02', 'name' => 'Lhoknga'],
            ],
            '11.07' => [
                ['code' => '11.07.03', 'name' => 'Batee'],
                ['code' => '11.07.04', 'name' => 'Delima'],
            ],
            '11.08' => [
                ['code' => '11.08.01', 'name' => 'Baktiya'],
                ['code' => '11.08.02', 'name' => 'Dewantara'],
            ],
            '11.09' => [
                ['code' => '11.09.01', 'name' => 'Simeulue Tengah'],
                ['code' => '11.09.02', 'name' => 'Salang'],
            ],
            '11.10' => [
                ['code' => '11.10.01', 'name' => 'Pulau Banyak'],
                ['code' => '11.10.02', 'name' => 'Simpang Kanan'],
            ],
            '11.11' => [
                ['code' => '11.11.01', 'name' => 'Samalanga'],
                ['code' => '11.11.02', 'name' => 'Jeunieb'],
            ],
            '11.12' => [
                ['code' => '11.12.01', 'name' => 'Blangpidie'],
                ['code' => '11.12.02', 'name' => 'Tangan-Tangan'],
            ],
            '11.13' => [
                ['code' => '11.13.01', 'name' => 'Blangkejeren'],
                ['code' => '11.13.02', 'name' => 'Kutapanjang'],
            ],
            '11.14' => [
                ['code' => '11.14.01', 'name' => 'Teunom'],
                ['code' => '11.14.02', 'name' => 'Krueng Sabee'],
            ],
            '11.15' => [
                ['code' => '11.15.01', 'name' => 'Kuala'],
                ['code' => '11.15.02', 'name' => 'Seunagan'],
            ],
            '11.16' => [
                ['code' => '11.16.01', 'name' => 'Manyak Payed'],
                ['code' => '11.16.02', 'name' => 'Bendahara'],
            ],
            '11.17' => [
                ['code' => '11.17.01', 'name' => 'Pintu Rime Gayo'],
                ['code' => '11.17.02', 'name' => 'Permata'],
            ],
            '11.18' => [
                ['code' => '11.18.01', 'name' => 'Meureudu'],
                ['code' => '11.18.02', 'name' => 'Ulim'],
            ],
            '11.71' => [
                ['code' => '11.71.01', 'name' => 'Baiturrahman'],
                ['code' => '11.71.02', 'name' => 'Kuta Alam'],
            ],
            '11.72' => [
                ['code' => '11.72.01', 'name' => 'Sukakarya'],
                ['code' => '11.72.02', 'name' => 'Sukajaya'],
            ],
            '11.73' => [
                ['code' => '11.73.01', 'name' => 'Muara Dua'],
                ['code' => '11.73.02', 'name' => 'Banda Sakti'],
            ],
            '11.74' => [
                ['code' => '11.74.01', 'name' => 'Langsa Timur'],
                ['code' => '11.74.02', 'name' => 'Langsa Barat'],
            ],
            '11.75' => [
                ['code' => '11.75.01', 'name' => 'Simpang Kiri'],
                ['code' => '11.75.02', 'name' => 'Penanggalan'],
            ],
        ];

        foreach ($districtsByCity as $cityCode => $districts) {
            $city = City::where('code', $cityCode)->firstOrFail();

            foreach ($districts as $attributes) {
                $district = District::withTrashed()->updateOrCreate(
                    ['code' => $attributes['code']],
                    [
                        'city_id' => $city->id,
                        'name' => $attributes['name'],
                    ]
                );

                if ($district->trashed()) {
                    $district->restore();
                }
            }
        }
    }
}
