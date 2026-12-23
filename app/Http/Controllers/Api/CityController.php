<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCityRequest;
use App\Http\Requests\UpdateCityRequest;
use App\Http\Resources\CityResource;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CityController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CityResource::collection(City::with('province')
            ->orderBy('code')
            ->paginate(10));
    }

    public function byProvince(Province $province): AnonymousResourceCollection
    {
        return CityResource::collection($province->cities()
            ->with('province')
            ->orderBy('code')
            ->paginate(10));
    }

    public function store(StoreCityRequest $request): JsonResponse
    {
        $city = City::create($request->validated());

        return (new CityResource($city->load('province')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(City $city): CityResource
    {
        $city->load('province');

        return new CityResource($city);
    }

    public function update(UpdateCityRequest $request, City $city): CityResource
    {
        $city->update($request->validated());

        return new CityResource($city->load('province'));
    }

    public function destroy(City $city): Response|JsonResponse
    {
        if ($city->districts()->exists()) {
            return response()->json(['message' => 'City still has districts.'], 409);
        }

        $city->delete();

        return response()->noContent();
    }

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
