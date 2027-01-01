<?php

namespace App\Services;

use App\DTO\Storefront\CatalogFilterData;
use App\DTO\Storefront\ItemSuggestData;
use App\DTO\Storefront\ProductVariantSelectionData;
use App\DTO\Storefront\SectionItemsFilterData;
use App\Models\Category;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Item;
use App\Models\Product;
use App\Models\Section;
use App\Models\Slider;
use App\Services\Contracts\StorefrontServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Validation\ValidationException;

class StorefrontService implements StorefrontServiceInterface
{
    /** @return Collection<int, Category> */
    public function homeCategories(): Collection
    {
        return Category::homePageCategories();
    }

    /** @return Collection<int, Category> */
    public function navigationCategories(): Collection
    {
        return Category::activeNavigationTree();
    }

    /** @return Collection<int, Product> */
    public function featuredProducts(?string $search = null): Collection
    {
        return Product::featuredForHome(search: $search);
    }

    public function catalogItems(CatalogFilterData $filters): Paginator
    {
        return Item::catalog($filters);
    }

    /** @return Collection<int, Item> */
    public function suggestItems(ItemSuggestData $data): Collection
    {
        return Item::suggestForSearch($data);
    }

    public function categoryDetails(string $slug): Category
    {
        return Category::publicDetailsBySlug($slug);
    }

    public function sectionDetails(string $slug): Section
    {
        return Section::publicDetailsBySlug($slug);
    }

    public function sectionItems(SectionItemsFilterData $filters): Paginator
    {
        return Item::publicSectionItems($filters);
    }

    /** @return array<int, string> */
    public function catalogBrands(): array
    {
        return Brand::activeOptions();
    }

    public function productDetails(int $productId, ?ProductVariantSelectionData $selection = null): Product
    {
        $product = Product::storefrontDetails($productId);

        if ($selection === null || ! $product->hasFixedGroupVariants()) {
            return $product;
        }

        $variantId = $product->fixedVariantId($selection->colorId, $selection->sizeId);
        if ($variantId === null) {
            throw ValidationException::withMessages([
                'variant' => 'محصولی با رنگ و سایز انتخاب‌شده در این گروه موجود نیست.',
            ]);
        }

        return $variantId === $productId ? $product : Product::storefrontDetails($variantId);
    }

    public function productPurchaseOptions(Product $product): array
    {
        $variants = $product->storefrontPurchaseProducts()->map(function (Product $variant): array {
            $offer = $variant->bestVendorOffer();

            return [
                'price' => $offer?->effectivePrice($variant) ?? $variant->price,
                'stock' => min($variant->stock, $offer?->stock ?? $variant->stock),
                'shippingPrice' => $offer?->shipping_price ?? $variant->shipping_price,
            ];
        });

        $available = $variants->where('stock', '>', 0);
        $priced = $available->isNotEmpty() ? $available : $variants;
        $shippingPrices = $priced->pluck('shippingPrice')->unique();

        return [
            'minPrice' => $priced->min('price') ?? $product->price,
            'maxPrice' => $priced->max('price') ?? $product->price,
            'stock' => $available->max('stock') ?? 0,
            'shippingPrice' => $shippingPrices->count() === 1 ? $shippingPrices->first() : 0,
        ];
    }

    /** @return Collection<int, Product> */
    public function relatedProducts(int $categoryId, int $excludedItemId): Collection
    {
        return Item::relatedProducts($categoryId, $excludedItemId);
    }

    /** @param array<int, int> $visibleSectionIds
     *  @return Collection<int, Slider>
     */
    public function homeSliders(array $visibleSectionIds): Collection
    {
        return Slider::forHome($visibleSectionIds);
    }

    /** @return Collection<int, Banner> */
    public function homeBanners(): Collection
    {
        return Banner::forHome();
    }

    /** @return Collection<int, Item> */
    public function amazingItems(): Collection
    {
        return Item::amazingForHome();
    }

    /** @return Collection<int, Section> */
    public function homeSections(): Collection
    {
        return Section::forHome();
    }
}
