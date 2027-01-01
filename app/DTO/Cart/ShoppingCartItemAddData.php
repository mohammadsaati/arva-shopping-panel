<?php

namespace App\DTO\Cart;

final readonly class ShoppingCartItemAddData
{
    public function __construct(
        public int $productId,
        public int $quantity = 1,
        public ?int $vendorProductId = null,
        public ?int $colorId = null,
        public ?int $sizeId = null,
    ) {
    }
}
