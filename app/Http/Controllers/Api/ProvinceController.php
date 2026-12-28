<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProvinceRequest;
use App\Http\Resources\ProvinceResource;
use App\Models\Province;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;

class ProvinceController extends Controller
{
    /**
     * Daftar provinsi.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    #[QueryParameter('page', 'Nomor halaman pagination.', type: 'int', default: 1)]
    public function index()
    {
        return ProvinceResource::collection(Province::orderBy('code')->paginate(10));
    }

    /**
     * Membuat provinsi baru.
     *
     * Hanya admin yang sudah login yang boleh membuat provinsi.
     */
    public function store(ProvinceRequest $request): JsonResponse
    {
        $province = Province::create($request->validated());

        return (new ProvinceResource($province))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail provinsi.
     *
     * Dapat diakses oleh semua pengguna yang sudah login.
     */
    public function show(Province $province)
    {
        return new ProvinceResource($province);
    }

    /**
     * Memperbarui data provinsi.
     *
     * Hanya admin yang sudah login yang boleh mengubah provinsi.
     */
    public function update(ProvinceRequest $request, Province $province)
    {
        $province->update($request->validated());

        return new ProvinceResource($province);
    }

    /**
     * Menghapus provinsi secara soft delete.
     *
     * Hanya admin yang sudah login yang boleh menghapus provinsi.
     */
    #[Response(409, 'Provinsi masih memiliki kota.')]
    public function destroy(Province $province): HttpResponse|JsonResponse
    {
        if ($province->cities()->exists()) {
            return response()->json(['message' => 'Province still has cities.'], 409);
        }

        $province->delete();

        return response()->noContent();
    }
}
