<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ShowStorefrontProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'color_id' => ['nullable', 'required_with:size_id', 'integer', 'min:1'],
            'size_id' => ['nullable', 'required_with:color_id', 'integer', 'min:1'],
        ];
    }
}
