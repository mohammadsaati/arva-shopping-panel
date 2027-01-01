<?php

namespace Tests\Feature;

use App\Enums\GlobalStatusEnum;
use App\Livewire\Admin\Products\ProductVariantGroupTable;
use App\Models\Admin;
use App\Models\Category;
use App\Models\City;
use App\Models\Color;
use App\Models\Item;
use App\Models\ProductVariantGroup;
use App\Models\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminProductVariantGroupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->actingAs(Admin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'testing-password',
            'status' => GlobalStatusEnum::ACTIVE,
        ]), 'admin');
    }

    public function test_admin_can_create_and_filter_a_group_then_create_one_product_with_shared_stock(): void
    {
        $colors = Color::factory()->count(2)->create()->modelKeys();
        $sizes = Size::factory()->count(2)->create()->modelKeys();

        $this->get(route('admin.product-variant-groups.create'))->assertOk();
        $this->post(route('admin.product-variant-groups.store'), [
            'name' => 'Summer Set',
            'color_ids' => $colors,
            'size_ids' => $sizes,
        ])->assertRedirect(route('admin.product-variant-groups.index'));

        $this->post(route('admin.product-variant-groups.store'), [
            'name' => 'Color Match Only',
            'color_ids' => [$colors[0]],
            'size_ids' => [Size::factory()->create()->id],
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.product-variant-groups.store'), [
            'name' => 'Size Match Only',
            'color_ids' => [Color::factory()->create()->id],
            'size_ids' => [$sizes[0]],
        ])->assertSessionHasNoErrors();

        Livewire::test(ProductVariantGroupTable::class)
            ->set('colorId', (string) $colors[0])
            ->set('sizeId', (string) $sizes[0])
            ->assertSee('Summer Set')
            ->assertDontSee('Color Match Only')
            ->assertDontSee('Size Match Only');

        $group = ProductVariantGroup::query()->where('name', 'Summer Set')->firstOrFail();
        $city = City::factory()->create();
        $this->get(route('admin.items.create'))->assertOk()->assertSee('Summer Set');
        $this->post(route('admin.items.store'), [
            ...$this->itemInput(),
            'product' => [
                'variant_group_id' => $group->id,
                'price' => 85000,
                'stock' => 3,
                'shipping_price' => 5000,
            ],
            'city_rates' => [['city_id' => $city->id, 'shipping_price' => 3000]],
        ])->assertSessionHasNoErrors();

        $item = Item::query()->where('slug', 'test-item')->firstOrFail();
        $product = $item->products()->sole();
        $this->assertTrue($product->requiresVariantSelection());
        $this->assertSame($group->id, $product->variant_group_id);
        $this->assertSame(85000, $product->price);
        $this->assertSame(3, $product->stock);
        $this->assertSame(5000, $product->shipping_price);
        $this->assertDatabaseHas('product_cities', [
            'product_id' => $product->id,
            'city_id' => $city->id,
            'shipping_price' => 3000,
        ]);

        $this->put(route('admin.product-variant-groups.update', $group->id), [
            'name' => 'Summer Set',
            'color_ids' => [$colors[0]],
            'size_ids' => [$sizes[0]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, $group->colors()->count());
        $this->assertSame(1, $group->sizes()->count());
        $this->assertSame(1, $item->products()->count());
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_invalid_group_and_duplicate_membership_are_rejected(): void
    {
        $color = Color::factory()->create();
        $size = Size::factory()->create();

        $this->post(route('admin.product-variant-groups.store'), [
            'name' => 'Duplicate Members',
            'color_ids' => [$color->id, $color->id],
            'size_ids' => [$size->id],
        ])->assertSessionHasErrors('color_ids.0');

        $this->post(route('admin.items.store'), [
            ...$this->itemInput(),
            'product' => [
                'variant_group_id' => 999,
                'color_id' => $color->id,
                'price' => 85000,
                'stock' => 3,
            ],
        ])->assertSessionHasErrors(['product.variant_group_id', 'product.color_id']);

        $this->assertDatabaseCount('product_variant_groups', 0);
        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_item_creation_still_supports_a_manual_product_or_no_product(): void
    {
        $color = Color::factory()->create();

        $this->post(route('admin.items.store'), [
            ...$this->itemInput(),
            'product' => ['color_id' => $color->id, 'price' => 0, 'stock' => 0],
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.items.store'), [
            ...$this->itemInput(),
            'slug' => 'without-product',
            'code' => 1002,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('items', 2);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseHas('products', [
            'variant_group_id' => null,
            'color_id' => $color->id,
            'price' => 0,
            'stock' => 0,
        ]);
    }

    private function itemInput(): array
    {
        return [
            'name' => 'Test Item',
            'slug' => 'test-item',
            'code' => 1001,
            'category_id' => Category::factory()->create()->id,
            'status' => GlobalStatusEnum::ACTIVE->value,
        ];
    }
}
