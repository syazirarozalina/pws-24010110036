<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    use WithoutModelEvents;
    
    public function run(): void
    {
        $province = Province::where('code', 'PAPEG')->firstOrFail();

        City::create(['province_id' => $province->id, 'code' => '95.01', 'name' => 'Kabupaten Jayawijaya']);
        City::create(['province_id' => $province->id, 'code' => '95.02', 'name' => 'Kabupaten Pegunungan Bintang']);
        City::create(['province_id' => $province->id, 'code' => '95.04', 'name' => 'Kabupaten Tolikara']);
        City::create(['province_id' => $province->id, 'code' => '95.07', 'name' => 'Kabupaten Lanny Jaya']);
    }
}