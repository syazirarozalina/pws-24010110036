<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_restore_city_yang_terhapus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        $city->delete();

        $this->actingAs($admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertOk();
    }

    public function test_restore_city_gagal_409_jika_province_masih_terhapus(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        $city->delete();
        $province->delete();

        $this->actingAs($admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertStatus(409);
    }

    public function test_operator_ditolak_restore_district_403(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        $district = District::create(['city_id' => $city->id, 'code' => '52.71.05', 'name' => 'Selaparang']);
        $district->delete();

        $this->actingAs($operator, 'api')
            ->postJson("/api/districts/{$district->id}/restore")
            ->assertStatus(403);
    }
}