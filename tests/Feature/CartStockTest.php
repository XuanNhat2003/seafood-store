<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm thử các quy tắc kiểm tra tồn kho và trạng thái sản phẩm trong Giỏ hàng (Cart):
 * thêm sản phẩm, cập nhật số lượng, xóa sản phẩm khi đặt số lượng <= 0, và chặn vượt tồn kho / ngừng kinh doanh.
 */
class CartStockTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra cập nhật số lượng sản phẩm trong giỏ thành công khi số lượng mới <= tồn kho.
     * - Kỳ vọng API trả về HTTP 200 cùng tổng số lượng và thông tin tồn kho chính xác.
     * - Dữ liệu trong bảng cart_items được cập nhật đúng số lượng mới.
     */
    public function test_update_quantity_within_stock_succeeds()
    {
        // Chuẩn bị: tạo user, sản phẩm tồn kho 5, trong giỏ hiện có 1
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        // Thực hiện: cập nhật số lượng lên 5 (bằng đúng tồn kho)
        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 5]);

        // Kiểm tra: trả về 200, JSON khớp và DB đã lưu quantity = 5
        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 5)
            ->assertJsonPath('items.0.quantity', 5)
            ->assertJsonPath('items.0.stockQuantity', 5);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 5,
        ]);
    }

    /**
     * Kiểm tra hệ thống từ chối khi cập nhật số lượng vượt quá tồn kho hiện có.
     * - Kỳ vọng trả về lỗi HTTP 400 kèm thông báo hết hàng và số lượng tối đa (maxQuantity).
     * - Số lượng cũ trong DB vẫn được giữ nguyên, không bị thay đổi.
     */
    public function test_update_quantity_exceeding_stock_is_rejected()
    {
        // Chuẩn bị: sản phẩm chỉ còn 3 trong kho, giỏ hàng đang có 2
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        // Thực hiện: cố gắng tăng số lượng lên 4 (> 3)
        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 4]);

        // Kiểm tra: bị từ chối với mã 400 và số lượng trong DB vẫn là 2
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

    /**
     * Kiểm tra hệ thống từ chối cập nhật số lượng nếu sản phẩm đã ngừng kinh doanh (is_active = false).
     * - Kỳ vọng trả về HTTP 400 kèm thông báo sản phẩm không tồn tại hoặc đã ngừng kinh doanh.
     * - Số lượng trong DB không thay đổi.
     */
    public function test_update_quantity_for_inactive_product_is_rejected()
    {
        // Chuẩn bị: sản phẩm còn tồn kho nhưng đã bị tắt trạng thái kinh doanh
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 10, 'is_active' => false]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $product->price,
        ]);

        // Thực hiện: gửi yêu cầu cập nhật số lượng lên 2
        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 2]);

        // Kiểm tra: bị từ chối (400) và dữ liệu trong DB giữ nguyên quantity = 1
        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.',
            ]);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 1,
        ]);
    }

    /**
     * Kiểm tra khi người dùng cập nhật số lượng về 0 (hoặc số âm) thì sản phẩm sẽ bị xóa khỏi giỏ hàng.
     * - Kỳ vọng API trả về HTTP 200, totalItems = 0 và bản ghi bị xóa khỏi bảng cart_items.
     */
    public function test_update_quantity_zero_or_negative_removes_item()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 5]);
        $item = $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        // Gửi số lượng = 0 để xóa sản phẩm khỏi giỏ
        $response = $this->actingAs($user)
            ->putJson("/gio-hang/items/{$item->id}", ['quantity' => 0]);

        $response->assertStatus(200)
            ->assertJsonPath('totalItems', 0);

        // Xác nhận bản ghi đã bị xóa hoàn toàn khỏi DB
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    /**
     * Kiểm tra khi thêm sản phẩm vào giỏ: nếu (số lượng đã có trong giỏ + số lượng thêm mới) > tồn kho
     * thì hệ thống phải từ chối và trả về HTTP 400 kèm maxQuantity.
     */
    public function test_add_to_cart_rejects_when_existing_plus_new_exceeds_stock()
    {
        // Chuẩn bị: tồn kho 3, trong giỏ đã có sẵn 2
        $user = $this->createUser();
        $product = $this->createProduct(['stock_quantity' => 3]);
        $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => $product->price,
        ]);

        // Thực hiện: thêm tiếp 2 sản phẩm nữa (tổng 2 + 2 = 4 > tồn kho 3)
        $response = $this->actingAs($user)
            ->postJson('/gio-hang/items', [
                'productId' => $product->id,
                'quantity' => 2,
            ]);

        // Kiểm tra: bị từ chối với mã 400
        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Không đủ hàng trong kho. Còn lại: 3.',
                'maxQuantity' => 3,
            ]);
    }
}
