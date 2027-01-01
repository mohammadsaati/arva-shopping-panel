<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RemoveShoppingCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required_without:cart_item_id', 'prohibits:cart_item_id', 'integer', 'min:1'],
            'cart_item_id' => ['required_without:product_id', 'integer', 'min:1'],
        ];
    }

    public function productId(): int
    {
        return $this->integer('product_id');
    }

    public function cartItemId(): ?int
    {
        return $this->filled('cart_item_id') ? $this->integer('cart_item_id') : null;
    }
}
