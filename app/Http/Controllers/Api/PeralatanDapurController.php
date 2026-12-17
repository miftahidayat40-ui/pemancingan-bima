<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeralatanDapurRequest;
use App\Http\Requests\UpdatePeralatanDapurRequest;
use App\Http\Resources\PeralatanDapurResource;
use App\Models\PeralatanDapur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PeralatanDapurController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PeralatanDapurResource::collection(
            PeralatanDapur::query()->orderBy('id')->get(),
        );
    }

    public function store(StorePeralatanDapurRequest $request): JsonResponse
    {
        $peralatanDapur = PeralatanDapur::query()->create($request->validated());

        return (new PeralatanDapurResource($peralatanDapur))
            ->response()
            ->setStatusCode(201);
    }

    public function show(PeralatanDapur $peralatanDapur): PeralatanDapurResource
    {
        return new PeralatanDapurResource($peralatanDapur);
    }

    public function update(UpdatePeralatanDapurRequest $request, PeralatanDapur $peralatanDapur): PeralatanDapurResource
    {
        $peralatanDapur->update($request->validated());

        return new PeralatanDapurResource($peralatanDapur);
    }

    public function destroy(PeralatanDapur $peralatanDapur): JsonResponse
    {
        $peralatanDapur->delete();

        return response()->json(null, 204);
    }
}
