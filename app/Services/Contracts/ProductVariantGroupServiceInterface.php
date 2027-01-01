<?php

namespace App\Services\Contracts;

use App\DTO\Product\ProductVariantGroupData;
use App\DTO\Product\ProductVariantGroupFilterData;
use App\Models\ProductVariantGroup;
use Illuminate\Contracts\Pagination\Paginator;

interface ProductVariantGroupServiceInterface
{
    public function filter(ProductVariantGroupFilterData $filters): Paginator;

    public function formOptions(): array;

    public function details(int $groupId): ProductVariantGroup;

    public function create(ProductVariantGroupData $data): void;

    public function update(int $groupId, ProductVariantGroupData $data): void;
}
