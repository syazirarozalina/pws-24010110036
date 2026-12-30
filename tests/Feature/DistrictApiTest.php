<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_district_bisa_diakses_dengan_token(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        District::create(['city_id' => $city->id, 'code' => '52.71.05', 'name' => 'Selaparang']);

        $this->actingAs($user, 'api')
            ->getJson('/api/districts?page=1')
            ->assertOk();
    }

    public function test_operator_bisa_membuat_district_dan_dapat_201(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);

        $this->actingAs($operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $city->id,
                'code' => '52.71.01',
                'name' => 'Ampenan',
            ])
            ->assertStatus(201);
    }

    public function test_user_biasa_ditolak_membuat_district_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);

        $this->actingAs($user, 'api')
            ->postJson('/api/districts', [
                'city_id' => $city->id,
                'code' => '52.71.01',
                'name' => 'Ampenan',
            ])
            ->assertStatus(403);
    }
}