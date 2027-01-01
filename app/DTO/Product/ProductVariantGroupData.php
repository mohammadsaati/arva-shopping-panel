<?php

namespace App\DTO\Product;

final readonly class ProductVariantGroupData
{
    /**
     * @param list<int> $colorIds
     * @param list<int> $sizeIds
     */
    public function __construct(
        public string $name,
        public array $colorIds,
        public array $sizeIds,
    ) {}
}
