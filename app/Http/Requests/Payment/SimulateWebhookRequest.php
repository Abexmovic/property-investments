<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimulateWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'exists:payments,reference'],
            'outcome' => ['sometimes', 'string', Rule::in(['success', 'failed'])],
        ];
    }
}
