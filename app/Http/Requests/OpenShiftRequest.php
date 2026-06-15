<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer'],
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'verification_auth_photo' => ['nullable', 'string'],
            'verification_method' => ['nullable', 'string', 'required_with:verification_auth_photo'],
        ];
    }
}
