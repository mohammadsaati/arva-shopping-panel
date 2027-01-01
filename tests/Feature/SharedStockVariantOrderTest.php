<?php

namespace Tests\Feature;

use App\DTO\CustomerAddress\CustomerAddressCreateData;
use App\DTO\Order\OrderStatusUpdateData;
use App\DTO\Order\PlaceOrderData;
use App\DTO\Product\ProductVariantGroupData;
use App\Enums\GlobalStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\UserTypeEnum;
use App\Models\Category;
use App\Models\City;
use App\Models\Color;
use App\Models\CustomerAddress;
use App\Models\Item;
use App\Models\PaymentGateway;
use App\Models\Product;
use App\Models\ProductVariantGroup;
use App\Models\Size;
use App\Models\User;
use App\Services\Contracts\OrderServiceInterface;
use App\Services\Contracts\ShoppingCartServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SharedStockVariantOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_fixed_group_variant_can_be_added_directly_from_the_product_page(): void
    {
        $this->withoutVite();
        [$product, $black, $white, $size] = $this->groupedProduct();
        $product->update(['color_id' => $black->id, 'size_id' => $size->id]);
        $other = Product::factory()->create([
            'item_id' => $product->item_id,
            'variant_group_id' => $product->variant_group_id,
            'color_id' => $white->id,
            'size_id' => $size->id,
            'price' => 85000,
            'stock' => 2,
            'status' => GlobalStatusEnum::ACTIVE,
        ]);
        $productUrl = route('shop.products.show', $product->id);

        $this->get($productUrl)->assertOk()
            ->assertSee('name="color_id"', false)
            ->assertSee('name="size_id"', false)
            ->assertSee('form="product-cart-form"', false)
            ->assertSee('style="--radio-swatch: #181818"', false)
            ->assertSee('style="--radio-swatch: #FFFFFF"', false)
            ->assertDontSee('class="radio-label">Black cotton', false)
            ->assertSee('Black cotton')
            ->assertSee('White cotton')
            ->assertSee('85,000')
            ->assertDontSee('بررسی قیمت و موجودی')
            ->assertDontSee('مدل‌های این کالا')
            ->assertSee(route('cart.items.store', $product->id), false);

        $this->from($productUrl)->post(route('cart.items.store', $product->id), [
            'color_id' => $white->id,
            'size_id' => $size->id,
        ])->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('shopping_cart_items', ['product_id' => $other->id, 'count' => 1]);
        $this->assertDatabaseMissing('shopping_cart_items', ['product_id' => $product->id]);
    }

    public function test_separate_selections_share_stock_and_keep_their_ids_in_the_order(): void
    {
        $this->withoutVite()->withSession(['shopping_key' => 'shared-stock-cart']);
        $buyer = User::factory()->create(['type' => UserTypeEnum::NORMAL, 'status' => GlobalStatusEnum::ACTIVE]);
        $this->actingAs($buyer);
        [$product, $black, $white, $size] = $this->groupedProduct();

        $details = route('shop.products.show', $product->id);
        $add = route('cart.items.store', $product->id);
        $this->get($details)->assertOk()
            ->assertSee('type="radio"', false)
            ->assertSee('name="color_id"', false)
            ->assertSee('name="size_id"', false)
            ->assertSee('form="product-cart-form"', false)
            ->assertSee('Black cotton')
            ->assertSee('White cotton')
            ->assertSee('40')
            ->assertDontSee('مدل‌های این کالا');
        $this->from($details)->post($add, ['quantity' => 1])->assertSessionHasErrors('variant');

        $unlisted = Color::factory()->create();
        $this->from($details)->post($add, [
            'color_id' => $unlisted->id,
            'size_id' => $size->id,
        ])->assertSessionHasErrors('variant');

        $blackSelection = ['color_id' => $black->id, 'size_id' => $size->id];
        $whiteSelection = ['color_id' => $white->id, 'size_id' => $size->id];
        $this->post($add, $blackSelection)->assertRedirect(route('cart.index'));
        $this->post($add, $blackSelection)->assertRedirect(route('cart.index'));
        $this->post($add, $whiteSelection)->assertRedirect(route('cart.index'));
        $this->from($details)->post($add, $whiteSelection)->assertSessionHasErrors('cart');

        $cart = app(ShoppingCartServiceInterface::class)->get('shared-stock-cart');
        $this->assertCount(2, $cart->items);
        $blackLine = $cart->items->firstWhere('color_id', $black->id);
        $whiteLine = $cart->items->firstWhere('color_id', $white->id);
        $this->assertSame(2, $blackLine->count);
        $this->assertSame(1, $whiteLine->count);
        $this->from(route('cart.index'))->post(route('cart.update'), [
            'lines' => [$whiteLine->id => 2],
        ])->assertSessionHasErrors('cart');

        $this->post(route('cart.items.remove'), ['cart_item_id' => $whiteLine->id])->assertRedirect(route('cart.index'));
        $this->assertDatabaseMissing('shopping_cart_items', ['id' => $whiteLine->id]);
        $this->assertDatabaseHas('shopping_cart_items', ['id' => $blackLine->id, 'count' => 2]);
        $this->post($add, $whiteSelection)->assertRedirect(route('cart.index'));

        $checkout = $this->checkoutData($buyer);
        $this->get(route('checkout.show'))->assertOk()->assertSee('Black cotton')->assertSee('White cotton');
        $orders = app(OrderServiceInterface::class);
        $order = $orders->place($buyer, 'shared-stock-cart', $checkout);

        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('order_items', [...$blackSelection, 'order_id' => $order->id, 'product_id' => $product->id, 'count' => 2]);
        $this->assertDatabaseHas('order_items', [...$whiteSelection, 'order_id' => $order->id, 'product_id' => $product->id, 'count' => 1]);
        $this->assertSame(0, $product->fresh()->stock);
        $this->get(route('orders.show', $order->id))->assertOk()->assertSee('Black cotton')->assertSee('White cotton');

        $orders->updateStatus($order->id, new OrderStatusUpdateData(OrderStatusEnum::CANCELLED));
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_checkout_rejects_lines_whose_total_exceeds_current_shared_stock(): void
    {
        $this->withSession(['shopping_key' => 'reduced-stock-cart']);
        [$product, $black, $white, $size] = $this->groupedProduct();
        $add = route('cart.items.store', $product->id);
        $this->post($add, ['quantity' => 2, 'color_id' => $black->id, 'size_id' => $size->id])->assertRedirect(route('cart.index'));
        $this->post($add, ['color_id' => $white->id, 'size_id' => $size->id])->assertRedirect(route('cart.index'));
        $product->update(['stock' => 2]);

        $buyer = User::factory()->create(['type' => UserTypeEnum::NORMAL, 'status' => GlobalStatusEnum::ACTIVE]);
        $checkout = $this->checkoutData($buyer);

        try {
            app(OrderServiceInterface::class)->place($buyer, 'reduced-stock-cart', $checkout);
            $this->fail('Checkout accepted a quantity above the shared stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cart', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('shopping_cart_items', 2);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_checkout_rejects_a_selection_removed_from_the_group(): void
    {
        $buyer = User::factory()->create(['type' => UserTypeEnum::NORMAL, 'status' => GlobalStatusEnum::ACTIVE]);
        $this->actingAs($buyer)->withSession(['shopping_key' => 'changed-group-cart']);
        [$product, $black, $white, $size] = $this->groupedProduct();
        $this->post(route('cart.items.store', $product->id), [
            'color_id' => $black->id,
            'size_id' => $size->id,
        ])->assertRedirect(route('cart.index'));

        ProductVariantGroup::updateGroup($product->variant_group_id, new ProductVariantGroupData(
            name: 'Cotton',
            colorIds: [$white->id],
            sizeIds: [$size->id],
        ));
        $checkout = $this->checkoutData($buyer);
        $this->from(route('checkout.show'))->post(route('checkout.store'), [
            'address_id' => $checkout->addressId,
            'payment_gateway_id' => $checkout->paymentGatewayId,
        ])->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    /** @return array{Product, Color, Color, Size} */
    private function groupedProduct(): array
    {
        $black = Color::factory()->create(['name' => 'Black cotton', 'value' => '#181818']);
        $white = Color::factory()->create(['name' => 'White cotton', 'value' => '#FFFFFF']);
        $size = Size::factory()->create(['value' => '40']);
        $group = ProductVariantGroup::createGroup(new ProductVariantGroupData(
            name: 'Cotton',
            colorIds: [$black->id, $white->id],
            sizeIds: [$size->id],
        ));
        $category = Category::factory()->create(['status' => GlobalStatusEnum::ACTIVE]);
        $item = Item::factory()->create(['category_id' => $category->id, 'status' => GlobalStatusEnum::ACTIVE]);
        $product = Product::factory()->create([
            'item_id' => $item->id,
            'variant_group_id' => $group->id,
            'color_id' => null,
            'size_id' => null,
            'price' => 85000,
            'stock' => 3,
            'shipping_price' => 0,
            'status' => GlobalStatusEnum::ACTIVE,
        ]);

        return [$product, $black, $white, $size];
    }

    private function checkoutData(User $buyer): PlaceOrderData
    {
        $city = City::factory()->create(['status' => GlobalStatusEnum::ACTIVE]);
        $address = CustomerAddress::createForUser($buyer, new CustomerAddressCreateData(
            provinceId: $city->province_id,
            cityId: $city->id,
            fullAddress: 'نشانی آزمایشی',
            phoneNumber: '09123456782',
            recipientName: 'خریدار',
            recipientNationalCode: null,
        ));
        $gateway = PaymentGateway::query()->firstOrFail();
        $gateway->update(['status' => GlobalStatusEnum::ACTIVE]);

        return new PlaceOrderData(addressId: $address->id, paymentGatewayId: $gateway->id);
    }
}
