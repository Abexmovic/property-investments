<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Property;
use Illuminate\Database\Eloquent\Collection;

class PropertyService
{
    public function list(?string $status = null, ?string $search = null): Collection
    {
        return Property::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->get();
    }

    public function create(array $data): Property
    {
        return Property::create([
            'title' => $data['title'],
            'location' => $data['location'],
            'description' => $data['description'],
            'total_value' => (int) $data['total_value'],
            'price_per_unit' => (int) $data['price_per_unit'],
            'total_units' => (int) $data['total_units'],
            'available_units' => (int) ($data['available_units'] ?? $data['total_units']),
            'expected_annual_return' => $data['expected_annual_return'],
            'status' => $data['status'] ?? Property::STATUS_OPEN,
        ]);
    }

    public function update(Property $property, array $data): Property
    {
        $totalUnits = (int) ($data['total_units'] ?? $property->total_units);
        $availableUnits = (int) ($data['available_units'] ?? $property->available_units);

        if ($availableUnits > $totalUnits) {
            throw new DomainException('Available units cannot exceed total units.', 422);
        }

        $property->update($data);

        return $property->fresh();
    }

    public function delete(Property $property): void
    {
        if ($property->investments()->exists()) {
            throw new DomainException('Cannot delete a property that already has active investments.', 422);
        }

        $property->delete();
    }
}
