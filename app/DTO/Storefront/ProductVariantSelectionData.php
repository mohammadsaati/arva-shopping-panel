<?php

namespace App\DTO\Storefront;

final readonly class ProductVariantSelectionData
{
    public function __construct(public int $colorId, public int $sizeId) {}
}
