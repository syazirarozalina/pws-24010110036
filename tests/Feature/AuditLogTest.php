<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function prepareAuditLogFile(): string
    {
        $path = storage_path('logs/test-audit.log');
        @unlink($path);

        config([
            'logging.channels.audit' => [
                'driver' => 'single',
                'path' => $path,
                'level' => 'debug',
            ],
        ]);

        if (method_exists(Log::getFacadeRoot(), 'purge')) {
            Log::purge('audit');
        }
        Log::forgetChannel('audit');

        return $path;
    }

    private function readJsonLines(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $rows = [];

        foreach ($lines as $line) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $rows[] = $decoded;
            }
        }

        return $rows;
    }

    public function test_update_city_menulis_audit_log_tanpa_id_dan_timestamp(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);

        $path = $this->prepareAuditLogFile();

        $this->actingAs($operator, 'api')
            ->putJson("/api/cities/{$city->id}", [
                'province_id' => $province->id,
                'code' => '52.71',
                'name' => 'Kota Mataram Baru',
            ])
            ->assertOk();

        $rows = $this->readJsonLines($path);
        $this->assertNotEmpty($rows, 'File test-audit.log masih kosong.');

        $updated = array_values(array_filter(
            $rows,
            fn ($r) => str_contains((string) json_encode($r), 'updated')
        ));
        $this->assertNotEmpty($updated);

        $last = end($updated);
        $changes = $last['context']['changes'] ?? $last['changes'] ?? [];

        $this->assertArrayNotHasKey('id', $changes);
        $this->assertArrayNotHasKey('created_at', $changes);
        $this->assertArrayNotHasKey('updated_at', $changes);
    }

    public function test_request_ditolak_403_tidak_menulis_audit_log(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);

        $path = $this->prepareAuditLogFile();

        $this->actingAs($user, 'api')
            ->putJson("/api/cities/{$city->id}", [
                'province_id' => $province->id,
                'code' => '52.71',
                'name' => 'Ditolak',
            ])
            ->assertStatus(403);

        $this->assertSame([], $this->readJsonLines($path));
    }

    public function test_restore_city_hanya_menulis_satu_baris_restored(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $province = Province::create(['code' => '52', 'name' => 'Nusa Tenggara Barat']);
        $city = City::create(['province_id' => $province->id, 'code' => '52.71', 'name' => 'Kota Mataram']);
        $city->delete();

        $path = $this->prepareAuditLogFile();

        $this->actingAs($admin, 'api')
            ->postJson("/api/cities/{$city->id}/restore")
            ->assertOk();

        $rows = $this->readJsonLines($path);
        $restored = array_filter(
            $rows,
            fn ($r) => str_contains((string) json_encode($r), 'restored')
        );

        $this->assertCount(1, $restored);
    }
}