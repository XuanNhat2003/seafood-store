<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Kiểm thử giỏ hàng và giới hạn tồn kho
class CartStockTest extends TestCase
{
    use RefreshDatabase;

    // Cập nhật số lượng trong tồn kho -> thành công (200)
    public function test_update_quantity_within_stock_succeeds()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 5]);

        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 5)
            ->assertJsonPath('items.0.quantity', 5)
            ->assertJsonPath('items.0.stockQuantity', 5);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 5,
        ]);
    }

    // Cập nhật vượt tồn kho -> báo lỗi (400), giữ nguyên số lượng cũ
    public function test_update_quantity_exceeding_stock_is_rejected()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 4]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Không đủ hàng trong kho. Còn lại: 3.',
                'maxQuantity' => 3,
            ]);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 2,
        ]);
    }

    // Sản phẩm ngừng kinh doanh -> từ chối cập nhật (400)
    public function test_update_quantity_for_inactive_product_is_rejected()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 10, 'is_active' => false]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 2]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
            ]);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    // Đặt số lượng <= 0 -> xóa sản phẩm khỏi giỏ
    public function test_update_quantity_zero_or_negative_removes_item()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 0]);

        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 0);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    // Thêm vào giỏ làm (đã có + thêm mới) > tồn kho -> từ chối (400)
    public function test_add_to_cart_rejects_when_existing_plus_new_exceeds_stock()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->postJson('/gio-hang/items', [
                'productId' => $product->id,
                'quantity' => 2,
            ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Không đủ hàng trong kho. Còn lại: 3.',
                'maxQuantity' => 3,
            ]);
    }
}
