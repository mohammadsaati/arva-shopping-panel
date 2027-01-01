<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $shopping_cart_id
 * @property int $product_id
 * @property int|null $vendor_product_id
 * @property int|null $color_id
 * @property int|null $size_id
 * @property string $selection_key
 * @property int $count
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read ShoppingCart $cart
 * @property-read Product $product
 * @property-read VendorProduct|null $vendorProduct
 */

#[Guarded('id')]
class ShoppingCartItem extends Model
{
    use HasFactory;

    public function cart(): BelongsTo
    {
        return $this->belongsTo(ShoppingCart::class, 'shopping_cart_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function vendorProduct(): BelongsTo
    {
        return $this->belongsTo(VendorProduct::class);
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(Color::class);
    }

    public function size(): BelongsTo
    {
        return $this->belongsTo(Size::class);
    }

    protected function casts(): array
    {
        return [
            'vendor_product_id' => 'integer',
            'color_id' => 'integer',
            'size_id' => 'integer',
            'count' => 'integer',
        ];
    }

    public static function removeFromCart(int $cartId, int $productId): void
    {
        self::query()
            ->where('shopping_cart_id', $cartId)
            ->where('product_id', $productId)
            ->where('selection_key', '')
            ->delete();
    }

    public static function removeLine(int $cartId, int $cartItemId): void
    {
        self::query()->where('shopping_cart_id', $cartId)->whereKey($cartItemId)->delete();
    }

    /** @return Collection<int, self> */
    public static function forCartProduct(int $cartId, int $productId): Collection
    {
        return self::query()
            ->where('shopping_cart_id', $cartId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->get();
    }

    /** @return Collection<int, self> */
    public static function lockForCart(int $cartId): Collection
    {
        return self::query()
            ->where('shopping_cart_id', $cartId)
            ->orderBy('product_id')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public static function createForCart(
        ShoppingCart $cart,
        Product $product,
        int $quantity,
        ?VendorProduct $offer = null,
        ?int $colorId = null,
        ?int $sizeId = null,
    ): self {
        $item = new self();
        $item->shopping_cart_id = $cart->id;
        $item->product_id = $product->id;
        $item->vendor_product_id = $offer?->id;
        $item->color_id = $colorId;
        $item->size_id = $sizeId;
        $item->selection_key = $colorId === null ? '' : "{$colorId}:{$sizeId}";
        $item->count = $quantity;
        $item->save();

        return $item;
    }

    public function updateQuantity(int $quantity): void
    {
        $this->count = $quantity;
        $this->save();
    }

    public function selectOffer(?VendorProduct $offer, int $quantity): void
    {
        $this->vendor_product_id = $offer?->id;
        $this->count = $quantity;
        $this->save();
    }

    public function unitPrice(): int
    {
        return $this->vendorProduct?->effectivePrice($this->product) ?? $this->product->price;
    }

    public function selectedColor(): ?Color
    {
        return $this->color ?? $this->product->color;
    }

    public function selectedSize(): ?Size
    {
        return $this->size ?? $this->product->size;
    }

    public function availableStock(): int
    {
        return min($this->product->stock, $this->vendorProduct?->stock ?? $this->product->stock);
    }

    public static function clearCart(int $cartId): void
    {
        self::query()->where('shopping_cart_id', $cartId)->delete();
    }
}
