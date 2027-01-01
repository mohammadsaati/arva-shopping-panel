<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAdminProductVariantGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $uniqueName = Rule::unique('product_variant_groups', 'name');

        if ($this->route('groupId') !== null) {
            $uniqueName->ignore((int) $this->route('groupId'));
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'color_ids' => ['required', 'array', 'list', 'min:1'],
            'color_ids.*' => ['required', 'integer', 'distinct', 'exists:colors,id'],
            'size_ids' => ['required', 'array', 'list', 'min:1'],
            'size_ids.*' => ['required', 'integer', 'distinct', 'exists:sizes,id'],
        ];
    }
}
