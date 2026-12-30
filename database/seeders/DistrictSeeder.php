<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\District;
use Illuminate\Database\Console\Seeds\WithoutModelsEvents;
use Illuminate\Database\Seeder;

class DistrictSeeder extends Seeder
{
    use WithoutModelEvents;
    
    public function run(): void
    {
        $data = [
            '95.01' => [
                ['95.01.01', 'Wamena'],
                ['95.01.02', 'Kurulu'],
            ],
            '95.02' => [
                ['95.02.01', 'Oksibil'],
                ['95.02.02', 'Kiwirok'],
            ],
            '95.04' => [
                ['95.04.01', 'Karubaga'],
                ['95.04.02', 'Bokondini'],
            ],
            '95.07' => [
                ['95.07.01', 'Tiom'],
                ['95.07.02', 'Pirime'],
            ],
        ];

        foreach ($data as $kodeKota => $daftarDistrik) {
            $city = City::where('code', $kodeKota)->firstOrFail();

            foreach ($daftarDistrik as [$code, $name]) {
                District::create([
                    'city_id' => $city->id,
                    'code' => $code,
                    'name' => $name,
                ]);
            }
        }
    }
}