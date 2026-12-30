<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\Attributes\Response;

class DistrictController extends Controller
{
    /**
     * Daftar kecamatan.
     *
     * Menampilkan seluruh kecamatan dengan paginasi. Boleh diakses oleh user, operator, dan admin.
     */
    #[QueryParameter('page', description: 'Nomor halaman paginasi.', type: 'int', example: 1)]
    public function index()
    {
        return DistrictResource::collection(District::orderBy('code')->paginate(10));
    }

    /**
     * Daftar kecamatan berdasarkan kota/kabupaten.
     *
     * Menampilkan kecamatan milik kota/kabupaten tertentu dengan paginasi. Boleh diakses oleh user, operator, dan admin.
     */
    #[QueryParameter('page', description: 'Nomor halaman paginasi.', type: 'int', example: 1)]
    public function byCity(City $city)
    {
        return DistrictResource::collection(
            $city->districts()->orderBy('code')->paginate(10)
        );
    }

    /**
     * Tambah kecamatan baru.
     *
     * Menyimpan data kecamatan baru ke database. Boleh diakses oleh operator dan admin.
     */
    public function store(DistrictRequest $request)
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Detail kecamatan.
     *
     * Menampilkan detail satu kecamatan beserta relasi kota/kabupatennya. Boleh diakses oleh user, operator, dan admin.
     */
    public function show(District $district)
    {
        return new DistrictResource($district->load('city'));
    }

    /**
     * Ubah data kecamatan.
     *
     * Memperbarui data kecamatan yang sudah ada. Boleh diakses oleh operator dan admin.
     */
    public function update(DistrictRequest $request, District $district)
    {
        $district->update($request->validated());

        return new DistrictResource($district);
    }

    /**
     * Hapus kecamatan.
     *
     * Melakukan soft delete pada data kecamatan. Boleh diakses oleh operator dan admin.
     */
    public function destroy(District $district)
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Pulihkan kecamatan yang terhapus.
     *
     * Mengembalikan data kecamatan yang di-soft-delete selama kota/kabupaten induknya tidak terhapus. Khusus admin.
     */
    #[Response(404, description: 'Data kecamatan yang terhapus tidak ditemukan.')]
    #[Response(409, description: 'Kota/kabupaten induk masih dalam status terhapus.')]
    public function restore(int $id)
    {
        $district = District::onlyTrashed()->findOrFail($id);

        $cityDeleted = City::withTrashed()
            ->whereKey($district->city_id)
            ->whereNotNull('deleted_at')
            ->exists();

        abort_if($cityDeleted, 409, 'City is deleted.');

        $district->restore();

        return new DistrictResource($district->fresh());
    }
}