<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Models\Property;
use App\Services\PropertyService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PropertyService $propertyService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Property::class);

        $properties = $this->propertyService->list(
            status: $request->query('status'),
            search: $request->query('search'),
        );

        return $this->success('Properties fetched successfully.', [
            'properties' => $properties,
        ]);
    }

    public function show(Property $property): JsonResponse
    {
        $this->authorize('view', $property);

        return $this->success('Property fetched successfully.', [
            'property' => $property,
        ]);
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $this->authorize('create', Property::class);

        $property = $this->propertyService->create($request->validated());

        return $this->success('Property created successfully.', [
            'property' => $property,
        ], 201);
    }

    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $this->authorize('update', $property);

        $updated = $this->propertyService->update($property, $request->validated());

        return $this->success('Property updated successfully.', [
            'property' => $updated,
        ]);
    }

    public function destroy(Property $property): JsonResponse
    {
        $this->authorize('delete', $property);

        $this->propertyService->delete($property);

        return $this->success('Property deleted successfully.');
    }
}
