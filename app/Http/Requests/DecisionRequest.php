<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isOperator();
    }

    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'stand' => ['nullable', 'regex:/^[0-9]{1,9}$/D'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
