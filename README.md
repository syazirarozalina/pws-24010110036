# Tugas 1 & 2 Pemrograman Web Service

REST API Wilayah (City dan District) dengan Laravel 13.

- **Nama:** Syazira Rozalina
- **NIM:** 24010110036

## Perhitungan Nomor Provinsi

Nomor provinsi = (dua digit terakhir NIM mod 38) + 1

- Dua digit terakhir NIM 24010110036 = 36
- 36 mod 38 = 36
- Nomor provinsi = 36 + 1 = 37, yaitu **Papua Pegunungan** (kode wilayah 95)

## Endpoint

Semua URL diawali `/api` dan dikirim dengan header `Accept: application/json`.

### City

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | /cities | Daftar kota, paginasi 10, urut code | 200 |
| GET | /provinces/{province}/cities | Daftar kota di satu provinsi | 200 / 404 |
| GET | /cities/{city} | Detail kota beserta province | 200 / 404 |
| POST | /cities | Tambah kota | 201 / 422 |
| PUT / PATCH | /cities/{city} | PUT wajib lengkap, PATCH boleh sebagian | 200 / 422 |
| DELETE | /cities/{city} | Hapus kota (soft delete), 409 jika masih punya kecamatan | 204 / 409 |

### District

| Method | URL | Keterangan | Status |
|---|---|---|---|
| GET | /districts | Daftar kecamatan, paginasi 10, urut code | 200 |
| GET | /cities/{city}/districts | Daftar kecamatan di satu kota | 200 / 404 |
| GET | /districts/{district} | Detail kecamatan beserta city | 200 / 404 |
| POST | /districts | Tambah kecamatan | 201 / 422 |
| PUT / PATCH | /districts/{district} | PUT wajib lengkap, PATCH boleh sebagian | 200 / 422 |
| DELETE | /districts/{district} | Hapus kecamatan (soft delete) | 204 |

### Province

CRUD `/provinces` dari praktikum. `DELETE /provinces/{province}` dibalas 409
jika provinsi masih punya kota.

## Menjalankan

```
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```
## Tugas 3: JWT dan Hak Akses

### Akun uji

| Email | Password | Role |
|---|---|---|
| admin@example.com | admin123 | admin |
| operator@example.com | operator123 | operator |
| user@example.com | user123 | user |

### Hak akses

| Endpoint | Tanpa token | user | operator | admin |
|---|---|---|---|---|
| GET semua endpoint provinces, cities, districts | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE /api/provinces | 401 | 403 | 403 | boleh |
| POST, PUT, PATCH, DELETE /api/cities dan /api/districts | 401 | 403 | boleh | boleh |
| POST /api/cities/{id}/restore dan /api/districts/{id}/restore | 401 | 403 | 403 | boleh |

Gate: `manage-provinces` (admin), `manage-regions` (admin dan operator), `restore-regions` (admin).

### Contoh respons restore

Berhasil (200), `POST /api/cities/5/restore` dengan token admin:

```json
{"data":{"id":11,"province_id":3,"code":"99.02","name":"Kota uji coba","created_at":"2026-12-23T10:27:29.000000Z","updated_at":"2026-12-23T10:42:35.000000Z"}}
```

Ditolak (409), restore kota yang provinsinya sudah dihapus:

```json
{ "message": "Province is deleted." }
```

## Tugas 4: Audit Log, Dokumentasi OpenAPI, dan Pengujian Otomatis

### Ringkasan Implementasi
- **Audit Log (`config/logging.php` & `app/Observers/AuditObserver.php`):** Channel `audit` menggunakan driver `daily` dengan `JsonFormatter` dan retensi `LOG_AUDIT_DAYS` (default 90 hari), dipasang pada `Province`, `City`, dan `District` melalui `#[ObservedBy(AuditObserver::class)]`, serta `WithoutModelEvents` pada seeder wilayah[span_3](start_span)[span_3](end_span)[span_4](start_span)[span_4](end_span).
- **Dokumentasi API (`config/scramble.php` & `api.json`):** Dokumentasi endpoint wilayah di `/docs/api` sudah diekspor ke `api.json` di root project (termasuk status `201`, parameter `page`, respons `409`/`404`, serta hak akses `admin`, `operator`, dan `user`)[span_5](start_span)[span_5](end_span)[span_6](start_span)[span_6](end_span).
- **Pengujian Otomatis (`tests/Feature/`):** `AuditLogTest`, `CityApiTest`, `DistrictApiTest`, dan `RestoreTest` berjalan hijau bersama `php artisan test` (14 passed, 21 assertions)[span_7](start_span)[span_7](end_span)[span_8](start_span)[span_8](end_span).

### Contoh Baris Audit Log (`city.updated`)
```json
{"message":"city.updated","context":{"user_id":2,"id":15,"changes":{"name":{"old":"Mataram","new":"Kota Mataram"}}},"level_name":"INFO","datetime":"2026-12-27T10:15:02.120511+00:00","extra":{"request_id":"6f0c1f0e-0000-0000-0000-000000000000"}}<img width="1552" height="756" alt="Bukti Pengujian" src="https://github.com/user-attachments/assets/98461116-3a5c-4279-9c48-1eee6023a7f1" />
