<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_city_bisa_diakses_dengan_token(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);

        $this->actingAs($user, 'api')
            ->getJson('/api/cities?page=1')
            ->assertOk();
    }

    public function test_operator_bisa_membuat_city_dan_dapat_201(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);

        $this->actingAs($operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => '52.01',
                'name' => 'Lombok Barat',
            ])
            ->assertStatus(201);
    }

    public function test_user_biasa_ditolak_membuat_city_403(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);

        $this->actingAs($user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $province->id,
                'code' => '52.01',
                'name' => 'Lombok Barat',
            ])
            ->assertStatus(403);
    }
}