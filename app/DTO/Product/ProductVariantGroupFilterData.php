<?php

namespace App\DTO\Product;

use App\DTO\BaseFilterData;

final readonly class ProductVariantGroupFilterData extends BaseFilterData
{
    public function __construct(
        public ?string $search = null,
        public ?int $colorId = null,
        public ?int $sizeId = null,
        int $perPage = 15,
        int $page = 1,
        array $sorts = ['id' => 'desc'],
    ) {
        parent::__construct(perPage: $perPage, page: $page, sorts: $sorts);
    }
}
