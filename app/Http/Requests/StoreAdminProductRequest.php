<?php

namespace App\Http\Requests;

use App\Enums\GlobalStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $shippingDisabled = $this->has('shipping_enabled') && ! $this->boolean('shipping_enabled');

        return [
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'price' => ['required', 'integer', 'min:0'],
            'color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'stock' => ['required', 'integer', 'min:0'],
            'shipping_enabled' => ['sometimes', 'boolean'],
            'shipping_price' => [Rule::excludeIf($shippingDisabled), 'nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', Rule::enum(GlobalStatusEnum::class)],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['required', 'image', 'max:5120'],
            'city_rates' => [Rule::excludeIf($shippingDisabled), 'nullable', 'array', 'max:100'],
            'city_rates.*.city_id' => ['required', 'integer', 'distinct', 'exists:cities,id'],
            'city_rates.*.shipping_price' => ['required', 'integer', 'min:0'],
        ];
    }
}
