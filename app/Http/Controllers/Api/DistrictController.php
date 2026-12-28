<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDistrictRequest;
use App\Http\Requests\UpdateDistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response as HttpResponse;

class DistrictController extends Controller
{
    /**
     * Daftar kecamatan.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    #[QueryParameter('page', 'Nomor halaman pagination.', type: 'int', default: 1)]
    public function index(): AnonymousResourceCollection
    {
        return DistrictResource::collection(District::with('city.province')
            ->orderBy('code')
            ->paginate(10));
    }

    /**
     * Daftar kecamatan dalam kota.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    #[QueryParameter('page', 'Nomor halaman pagination.', type: 'int', default: 1)]
    public function byCity(City $city): AnonymousResourceCollection
    {
        return DistrictResource::collection($city->districts()
            ->with('city.province')
            ->orderBy('code')
            ->paginate(10));
    }

    /**
     * Membuat kecamatan baru.
     *
     * Hanya admin dan operator yang sudah login yang boleh membuat kecamatan.
     */
    public function store(StoreDistrictRequest $request): JsonResponse
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district->load('city.province')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail kecamatan.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    public function show(District $district): DistrictResource
    {
        $district->load('city.province');

        return new DistrictResource($district);
    }

    /**
     * Memperbarui data kecamatan.
     *
     * Hanya admin dan operator yang sudah login yang boleh mengubah kecamatan.
     */
    public function update(UpdateDistrictRequest $request, District $district): DistrictResource
    {
        $district->update($request->validated());

        return new DistrictResource($district->load('city.province'));
    }

    /**
     * Menghapus kecamatan secara soft delete.
     *
     * Hanya admin dan operator yang sudah login yang boleh menghapus kecamatan.
     */
    public function destroy(District $district): HttpResponse
    {
        $district->delete();

        return response()->noContent();
    }

    /**
     * Memulihkan kecamatan yang telah dihapus.
     *
     * Hanya admin yang sudah login yang boleh memulihkan kecamatan.
     */
    #[Response(404, 'Kecamatan tidak ditemukan atau masih aktif.')]
    #[Response(409, 'Kota induk telah dihapus.')]
    public function restore(int $id): DistrictResource|JsonResponse
    {
        $district = District::onlyTrashed()->findOrFail($id);
        $city = City::withTrashed()->findOrFail($district->city_id);

        if ($city->trashed()) {
            return response()->json(['message' => 'City is deleted.'], 409);
        }

        $district->restore();

        return new DistrictResource($district->load('city.province'));
    }
}
