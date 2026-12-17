<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'total_value' => ['required', 'integer', 'min:1'],
            'price_per_unit' => ['required', 'integer', 'min:1'],
            'total_units' => ['required', 'integer', 'min:1'],
            'available_units' => ['sometimes', 'integer', 'min:0', 'lte:total_units'],
            'expected_annual_return' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', 'string', Rule::in([Property::STATUS_OPEN, Property::STATUS_FUNDED, Property::STATUS_CLOSED])],
        ];
    }
}
