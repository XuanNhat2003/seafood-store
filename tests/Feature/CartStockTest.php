<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartStockTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Config::set('app.url', 'http://localhost');
        url()->forceRootUrl('http://localhost');

        Artisan::call('migrate:fresh');
    }

    private function createCustomer(): User
    {
        return User::create([
            'email'     => 'khach@example.com',
            'password'  => bcrypt('secret123'),
            'full_name' => 'Khách Hàng Test',
            'role'      => 'customer',
            'is_active' => true,
        ]);
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::create([
            'name'      => 'Tôm cua',
            'slug'      => 'tom-cua-' . uniqid(),
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id'    => $category->id,
            'product_code'   => 'SP' . rand(1000, 9999),
            'name'           => 'Tôm hùm',
            'slug'           => 'tom-hum-' . uniqid(),
            'price'          => 500000,
            'stock_quantity' => 5,
            'unit'           => 'kg',
            'is_active'      => true,
        ], $overrides));
    }

    public function test_update_quantity_within_stock_succeeds()
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $cart = $user->getOrCreateCart();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity'   => 1,
            'price'      => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 5]);

        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 5)
            ->assertJsonPath('items.0.quantity', 5)
            ->assertJsonPath('items.0.stockQuantity', 5);

        $this->assertDatabaseHas('cart_items', [
            'id'       => $item->id,
            'quantity' => 5,
        ]);
    }

    public function test_update_quantity_exceeding_stock_is_rejected()
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $cart = $user->getOrCreateCart();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity'   => 2,
            'price'      => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 4]);

        $response->assertStatus(400)
            ->assertJson([
                'message'     => 'Không đủ hàng trong kho. Còn lại: 3.',
                'maxQuantity' => 3,
            ]);

        $this->assertDatabaseHas('cart_items', [
            'id'       => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_update_quantity_for_inactive_product_is_rejected()
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 10, 'is_active' => false]);
        $cart = $user->getOrCreateCart();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity'   => 1,
            'price'      => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 2]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
            ]);

        $this->assertDatabaseHas('cart_items', [
            'id'       => $item->id,
            'quantity' => 1,
        ]);
    }

    public function test_update_quantity_zero_or_negative_removes_item()
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $cart = $user->getOrCreateCart();
        $item = $cart->items()->create([
            'product_id' => $product->id,
            'quantity'   => 2,
            'price'      => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 0]);

        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 0);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_add_to_cart_rejects_when_existing_plus_new_exceeds_stock()
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $cart = $user->getOrCreateCart();
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity'   => 2,
            'price'      => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/gio-hang/items', [
                'productId' => $product->id,
                'quantity'  => 2,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'message'     => 'Không đủ hàng trong kho. Còn lại: 3.',
                'maxQuantity' => 3,
            ]);
    }
}
