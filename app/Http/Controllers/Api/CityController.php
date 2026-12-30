<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Attributes\Response;

class CityController extends Controller
{
    /**
     * Daftar kota/kabupaten.
     *
     * Menampilkan seluruh kota/kabupaten dengan paginasi. Boleh diakses oleh user, operator, dan admin.
     */
    #[QueryParameter('page', description: 'Nomor halaman paginasi.', type: 'int', example: 1)]
    public function index()
    {
        return CityResource::collection(City::orderBy('code')->paginate(10));
    }

    /**
     * Daftar kota/kabupaten berdasarkan provinsi.
     *
     * Menampilkan kota/kabupaten milik provinsi tertentu dengan paginasi. Boleh diakses oleh user, operator, dan admin.
     */
    #[QueryParameter('page', description: 'Nomor halaman paginasi.', type: 'int', example: 1)]
    public function byProvince(Province $province)
    {
        return CityResource::collection(
            $province->cities()->orderBy('code')->paginate(10)
        );
    }

    /**
     * Tambah kota/kabupaten baru.
     *
     * Menyimpan data kota/kabupaten baru ke database. Boleh diakses oleh operator dan admin.
     */
    public function store(CityRequest $request)
    {
        $city = City::create($request->validated());

        return (new CityResource($city))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail kota/kabupaten.
     *
     * Menampilkan detail satu kota/kabupaten beserta relasi provinsinya. Boleh diakses oleh user, operator, dan admin.
     */
    public function show(City $city)
    {
        return new CityResource($city->load('province'));
    }

    /**
     * Ubah data kota/kabupaten.
     *
     * Memperbarui data kota/kabupaten yang sudah ada. Boleh diakses oleh operator dan admin.
     */
    public function update(CityRequest $request, City $city)
    {
        $city->update($request->validated());

        return new CityResource($city);
    }

    /**
     * Hapus kota/kabupaten.
     *
     * Melakukan soft delete pada kota/kabupaten jika belum memiliki kecamatan. Boleh diakses oleh operator dan admin.
     */
    #[Response(409, description: 'Kota/kabupaten masih memiliki data kecamatan.')]
    public function destroy(City $city)
    {
        abort_if($city->districts()->exists(), 409, 'City still has districts.');

        $city->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan kota/kabupaten yang terhapus.
     *
     * Mengembalikan data kota/kabupaten yang di-soft-delete selama provinsinya tidak terhapus. Khusus admin.
     */
    #[Response(404, description: 'Data kota/kabupaten yang terhapus tidak ditemukan.')]
    #[Response(409, description: 'Provinsi induk masih dalam status terhapus.')]
    public function restore(int $id)
    {
        $city = City::onlyTrashed()->findOrFail($id);

        $provinceDeleted = Province::withTrashed()
            ->whereKey($city->province_id)
            ->whereNotNull('deleted_at')
            ->exists();

        abort_if($provinceDeleted, 409, 'Province is deleted.');

        $city->restore();

        return new CityResource($city->fresh());
    }
}