<?php

namespace App\Services;

use App\DTO\Product\ProductVariantGroupData;
use App\DTO\Product\ProductVariantGroupFilterData;
use App\Models\Color;
use App\Models\ProductVariantGroup;
use App\Models\Size;
use App\Services\Contracts\ProductVariantGroupServiceInterface;
use Illuminate\Contracts\Pagination\Paginator;

class ProductVariantGroupService implements ProductVariantGroupServiceInterface
{
    public function filter(ProductVariantGroupFilterData $filters): Paginator
    {
        return ProductVariantGroup::filter($filters);
    }

    public function formOptions(): array
    {
        return ['colors' => Color::options(), 'sizes' => Size::options()];
    }

    public function details(int $groupId): ProductVariantGroup
    {
        return ProductVariantGroup::details($groupId);
    }

    public function create(ProductVariantGroupData $data): void
    {
        ProductVariantGroup::createGroup($data);
    }

    public function update(int $groupId, ProductVariantGroupData $data): void
    {
        ProductVariantGroup::updateGroup($groupId, $data);
    }
}
