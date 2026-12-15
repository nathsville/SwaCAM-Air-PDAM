<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->active && ! $this->user()->isOperator();
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'integer', 'exists:periods,id'],
            'photo_id' => ['required', 'integer'],
            'stand' => ['required', 'regex:/^[0-9]{1,9}$/D'],
            'baseline_id' => ['present', 'nullable', 'integer'],
            'request_key' => ['required', 'uuid'],
            'confirmed' => ['required', 'accepted'],
        ];
    }
}
