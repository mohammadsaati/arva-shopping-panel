<?php

namespace App\DTO\Cart;

final readonly class ShoppingCartUpdateData
{
    /**
     * @param array<int|string, int> $quantities
     * @param array<int|string, int> $lineQuantities
     */
    public function __construct(public array $quantities = [], public array $lineQuantities = [])
    {
    }
}
