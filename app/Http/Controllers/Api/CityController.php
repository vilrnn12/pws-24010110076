<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCityRequest;
use App\Http\Requests\UpdateCityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response as HttpResponse;

class CityController extends Controller
{
    /**
     * Daftar kota.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    #[QueryParameter('page', 'Nomor halaman pagination.', type: 'int', default: 1)]
    public function index(): AnonymousResourceCollection
    {
        return CityResource::collection(City::with('province')
            ->orderBy('code')
            ->paginate(10));
    }

    /**
     * Daftar kota dalam provinsi.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    #[QueryParameter('page', 'Nomor halaman pagination.', type: 'int', default: 1)]
    public function byProvince(Province $province): AnonymousResourceCollection
    {
        return CityResource::collection($province->cities()
            ->with('province')
            ->orderBy('code')
            ->paginate(10));
    }

    /**
     * Membuat kota baru.
     *
     * Hanya admin dan operator yang sudah login yang boleh membuat kota.
     */
    public function store(StoreCityRequest $request): JsonResponse
    {
        $city = City::create($request->validated());

        return (new CityResource($city->load('province')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail kota.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    public function show(City $city): CityResource
    {
        $city->load('province');

        return new CityResource($city);
    }

    /**
     * Memperbarui data kota.
     *
     * Hanya admin dan operator yang sudah login yang boleh mengubah kota.
     */
    public function update(UpdateCityRequest $request, City $city): CityResource
    {
        $city->update($request->validated());

        return new CityResource($city->load('province'));
    }

    /**
     * Menghapus kota secara soft delete.
     *
     * Hanya admin dan operator yang sudah login yang boleh menghapus kota.
     */
    #[Response(409, 'Kota masih memiliki kecamatan.')]
    public function destroy(City $city): HttpResponse|JsonResponse
    {
        if ($city->districts()->exists()) {
            return response()->json(['message' => 'City still has districts.'], 409);
        }

        $city->delete();

        return response()->noContent();
    }

    /**
     * Memulihkan kota yang telah dihapus.
     *
     * Hanya admin yang sudah login yang boleh memulihkan kota.
     */
    #[Response(404, 'Kota tidak ditemukan atau masih aktif.')]
    #[Response(409, 'Provinsi induk telah dihapus.')]
    public function restore(int $id): CityResource|JsonResponse
    {
        $city = City::onlyTrashed()->findOrFail($id);
        $province = Province::withTrashed()->findOrFail($city->province_id);

        if ($province->trashed()) {
            return response()->json(['message' => 'Province is deleted.'], 409);
        }

        $city->restore();

        return new CityResource($city->load('province'));
    }
}
