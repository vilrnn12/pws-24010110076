<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDistrictRequest;
use App\Http\Requests\UpdateDistrictRequest;
use App\Http\Resources\DistrictResource;
use App\Models\City;
use App\Models\District;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DistrictController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DistrictResource::collection(District::with('city.province')
            ->orderBy('code')
            ->paginate(10));
    }

    public function byCity(City $city): AnonymousResourceCollection
    {
        return DistrictResource::collection($city->districts()
            ->with('city.province')
            ->orderBy('code')
            ->paginate(10));
    }

    public function store(StoreDistrictRequest $request): JsonResponse
    {
        $district = District::create($request->validated());

        return (new DistrictResource($district->load('city.province')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(District $district): DistrictResource
    {
        $district->load('city.province');

        return new DistrictResource($district);
    }

    public function update(UpdateDistrictRequest $request, District $district): DistrictResource
    {
        $district->update($request->validated());

        return new DistrictResource($district->load('city.province'));
    }

    public function destroy(District $district): Response
    {
        $district->delete();

        return response()->noContent();
    }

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
