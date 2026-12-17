<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'total_value' => ['sometimes', 'required', 'integer', 'min:1'],
            'price_per_unit' => ['sometimes', 'required', 'integer', 'min:1'],
            'total_units' => ['sometimes', 'required', 'integer', 'min:1'],
            'available_units' => ['sometimes', 'required', 'integer', 'min:0'],
            'expected_annual_return' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', 'required', 'string', Rule::in([Property::STATUS_OPEN, Property::STATUS_FUNDED, Property::STATUS_CLOSED])],
        ];
    }
}
