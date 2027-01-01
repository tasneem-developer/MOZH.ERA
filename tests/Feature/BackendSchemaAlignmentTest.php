<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WrappingType;
use App\Models\CustomBouquetDesign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackendSchemaAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_relations_follow_the_product_color_schema(): void
    {
        [$product, $color, $variant] = $this->createFlower();

        $this->assertSame($product->id, $variant->product->id);
        $this->assertSame($color->id, $variant->color->id);
        $this->assertSame($product->id, $variant->productColor->product->id);
        $this->assertSame($color->id, $variant->productColor->color->id);
        $this->assertTrue($variant->product()->whereKey($product->id)->exists());
        $this->assertTrue($variant->color()->whereKey($color->id)->exists());
        $this->assertSame([$variant->id], $color->productVariants->modelKeys());
        $this->assertSame('small', $variant->size);
    }

    public function test_checkout_records_variant_details_using_existing_columns(): void
    {
        $user = User::factory()->create();
        [$product, , $variant] = $this->createFlower();
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response = $this->actingAs($user)->post(route('checkout.store'));

        $order = Order::query()->sole();

        $response->assertRedirect(route('orders.show', $order));
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'subtotal' => '25.00',
        ]);
        $this->assertDatabaseHas('order_item_components', [
            'order_item_id' => $order->items()->sole()->id,
            'flower_name' => $product->name,
            'color_name' => $variant->color->name,
            'size_name' => 'small',
        ]);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_store_accepts_single_bouquet_and_custom_design_shapes(): void
    {
        $user = User::factory()->create();
        [$flower, $color, $variant] = $this->createFlower();

        $bouquetCategory = Category::create(['name' => 'Bouquets']);
        $bouquet = Product::create([
            'category_id' => $bouquetCategory->id,
            'name' => 'Rose bouquet',
            'product_type' => 'bouquet',
            'price' => 90,
            'is_active' => true,
        ]);
        $bouquet->bouquetItems()->create([
            'flower_variant_id' => $variant->id,
            'quantity' => 3,
        ]);

        $wrappingType = WrappingType::create([
            'name' => 'Silk wrapping',
            'additional_price' => 5,
            'is_active' => true,
        ]);
        $wrappingType->colors()->attach($color);
        $design = CustomBouquetDesign::create([
            'user_id' => $user->id,
            'wrapping_type_id' => $wrappingType->id,
            'wrapping_color_id' => $color->id,
            'wrapping_type_name' => $wrappingType->name,
            'wrapping_color_name' => $color->name,
            'wrapping_price' => 5,
            'total_price' => 30,
        ]);
        $design->flowers()->create([
            'flower_variant_id' => $variant->id,
            'flower_name' => $flower->name,
            'color_name' => $color->name,
            'size_name' => $variant->size,
            'unit_price' => $variant->price,
            'quantity' => 1,
            'subtotal' => $variant->price,
        ]);

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'product_id' => $flower->id,
                'product_variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'product_id' => $bouquet->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'custom_design_id' => $design->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $flower->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'product_id' => $bouquet->id,
            'product_variant_id' => null,
            'quantity' => 1,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'custom_design_id' => $design->id,
            'quantity' => 1,
        ]);

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();

        $cart = $cartResponse->viewData('cart');
        $singleItem = $cart->items->firstWhere('product_id', $flower->id);
        $customItem = $cart->items->firstWhere('custom_design_id', $design->id);
        $customFlower = $customItem->customDesign->flowers->sole();

        $this->assertSame($flower->id, $singleItem->productVariant->product->id);
        $this->assertSame($color->id, $singleItem->productVariant->color->id);
        $this->assertSame(
            $flower->id,
            $customFlower->flowerVariant->productColor->product->id
        );
        $this->assertSame(
            $color->id,
            $customFlower->flowerVariant->productColor->color->id
        );
    }

    public function test_cart_store_rejects_mixed_and_mismatched_item_shapes(): void
    {
        $user = User::factory()->create();
        [$flower, $color, $variant] = $this->createFlower();
        [$otherFlower, , $otherVariant] = $this->createFlower('Other rose');

        $bouquet = Product::create([
            'category_id' => $flower->category_id,
            'name' => 'Ready bouquet',
            'product_type' => 'bouquet',
            'price' => 75,
            'is_active' => true,
        ]);

        $wrappingType = WrappingType::create([
            'name' => 'Paper wrapping',
            'additional_price' => 4,
            'is_active' => true,
        ]);
        $wrappingType->colors()->attach($color);
        $design = CustomBouquetDesign::create([
            'user_id' => $user->id,
            'wrapping_type_id' => $wrappingType->id,
            'wrapping_color_id' => $color->id,
            'wrapping_type_name' => $wrappingType->name,
            'wrapping_color_name' => $color->name,
            'wrapping_price' => 4,
            'total_price' => 25,
        ]);

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'product_id' => $flower->id,
                'custom_design_id' => $design->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_id');

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'product_id' => $bouquet->id,
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'custom_design_id' => $design->id,
                'product_variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->actingAs($user)
            ->post(route('cart.store'), [
                'product_id' => $flower->id,
                'product_variant_id' => $otherVariant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('product_variant_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_checkout_preserves_ready_bouquet_and_custom_bouquet_snapshots(): void
    {
        $user = User::factory()->create();
        [$flower, $color, $variant] = $this->createFlower();

        $bouquet = Product::create([
            'category_id' => $flower->category_id,
            'name' => 'Ready snapshot bouquet',
            'product_type' => 'bouquet',
            'price' => 80,
            'is_active' => true,
        ]);
        $bouquet->bouquetItems()->create([
            'flower_variant_id' => $variant->id,
            'quantity' => 4,
        ]);

        $wrappingType = WrappingType::create([
            'name' => 'Gift wrap',
            'additional_price' => 6,
            'is_active' => true,
        ]);
        $wrappingType->colors()->attach($color);
        $design = CustomBouquetDesign::create([
            'user_id' => $user->id,
            'wrapping_type_id' => $wrappingType->id,
            'wrapping_color_id' => $color->id,
            'wrapping_type_name' => $wrappingType->name,
            'wrapping_color_name' => $color->name,
            'wrapping_price' => 6,
            'total_price' => 31,
        ]);
        $design->flowers()->create([
            'flower_variant_id' => $variant->id,
            'flower_name' => $flower->name,
            'color_name' => $color->name,
            'size_name' => 'small',
            'unit_price' => 12.5,
            'quantity' => 2,
            'subtotal' => 25,
        ]);

        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create([
            'product_id' => $bouquet->id,
            'quantity' => 1,
        ]);
        $cart->items()->create([
            'custom_design_id' => $design->id,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('checkout.store'));

        $response->assertRedirect();
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'total_amount' => '111.00',
            'payment_method' => 'cash',
            'fulfillment_type' => 'pickup',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_name' => 'Ready snapshot bouquet',
            'product_type' => 'bouquet',
            'subtotal' => '80.00',
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_name' => 'باقة مخصصة',
            'product_type' => 'custom_bouquet',
            'wrapping_type_name' => 'Gift wrap',
            'wrapping_color_name' => $color->name,
            'subtotal' => '31.00',
        ]);
        $this->assertDatabaseHas('order_item_components', [
            'flower_name' => $flower->name,
            'color_name' => $color->name,
            'size_name' => 'small',
            'quantity' => 4,
        ]);
        $this->assertDatabaseHas('order_item_components', [
            'flower_name' => $flower->name,
            'color_name' => $color->name,
            'size_name' => 'small',
            'quantity' => 2,
        ]);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_custom_bouquet_uses_active_colors_linked_to_its_wrapping_type(): void
    {
        $user = User::factory()->create();
        [, $color, $variant] = $this->createFlower();
        $wrappingType = WrappingType::create([
            'name' => 'Kraft paper',
            'additional_price' => 3,
            'is_active' => true,
        ]);
        $wrappingType->colors()->attach($color);

        $response = $this->actingAs($user)->post(route('custom-bouquet.store'), [
            'flowers' => [
                ['variant_id' => $variant->id, 'quantity' => 2],
            ],
            'wrapping_type_id' => $wrappingType->id,
            'wrapping_color_id' => $color->id,
        ]);

        $response->assertRedirect(route('cart.index'));
        $this->assertDatabaseHas('custom_bouquet_designs', [
            'user_id' => $user->id,
            'wrapping_type_id' => $wrappingType->id,
            'wrapping_color_id' => $color->id,
            'total_price' => '28.00',
        ]);
        $this->assertDatabaseHas('custom_bouquet_flowers', [
            'flower_variant_id' => $variant->id,
            'size_name' => 'small',
            'quantity' => 2,
        ]);
    }

    public function test_admin_dashboard_sales_summary_runs_with_sqlite(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->createOrder([
            'payment_status' => 'paid',
            'order_status' => 'completed',
            'total_amount' => 100,
            'created_at' => now()->subMonths(5)->startOfMonth(),
        ]);
        $this->createOrder([
            'payment_status' => 'paid',
            'order_status' => 'completed',
            'total_amount' => 400,
            'created_at' => now()->startOfMonth(),
        ]);
        $this->createOrder([
            'payment_status' => 'paid',
            'order_status' => 'cancelled',
            'total_amount' => 999,
            'created_at' => now()->startOfMonth(),
        ]);
        $this->createOrder([
            'payment_status' => 'unpaid',
            'order_status' => 'completed',
            'total_amount' => 888,
            'created_at' => now()->endOfMonth(),
        ]);
        $this->createOrder([
            'payment_status' => 'paid',
            'order_status' => 'pending',
            'total_amount' => 250,
            'created_at' => now(),
        ]);
        $this->createOrder([
            'payment_status' => 'paid',
            'order_status' => 'completed',
            'total_amount' => 9999,
            'created_at' => now()->subMonths(6)->startOfMonth(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $monthlySales = $response->original->getData()['monthlySales'];

        $this->assertCount(6, $monthlySales['labels']);
        $this->assertCount(6, $monthlySales['values']);
        $this->assertSame(100.0, $monthlySales['values'][0]);
        $this->assertSame(650.0, $monthlySales['values'][5]);
    }

    private function createOrder(array $attributes): Order
    {
        $user = $attributes['user'] ?? User::factory()->create();
        unset($attributes['user']);

        return Order::create(array_merge([
            'user_id' => $user->id,
            'order_number' => 'MZ-' . str()->random(10),
            'total_amount' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'fulfillment_type' => 'pickup',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    private function createFlower(string $name = 'Crochet rose'): array
    {
        $category = Category::firstOrCreate(['name' => 'Flowers']);
        $color = Color::create([
            'name' => $name === 'Crochet rose' ? 'Red' : $name . ' Red',
            'hex_code' => '#AA1122',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'product_type' => 'single',
            'price' => null,
            'is_active' => true,
        ]);
        $productColor = $product->productColors()->create([
            'color_id' => $color->id,
        ]);
        $variant = $productColor->variants()->create([
            'size' => 'small',
            'price' => 12.5,
            'is_available' => true,
        ]);

        return [$product, $color, $variant];
    }
}
