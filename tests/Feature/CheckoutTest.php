<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Voucher;
use App\Services\GoldenHourService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

// Kiểm thử đặt hàng, trừ tồn kho và áp dụng voucher
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('mail.default', 'array'); // Không gửi mail thật khi test
        GoldenHourService::clearCache();
    }

    // Đặt hàng COD thành công: tạo đơn, trừ tồn kho và xóa giỏ
    public function test_cod_checkout_creates_order_decrements_stock_and_clears_cart()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 250000, 'stock_quantity' => 8]);
        $expectedTotal = $product->effective_price * 3;
        $cart = $user->getOrCreateCart();
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => $product->effective_price,
        ]);

        $response = $this->actingAs($user)->post('/thanh-toan', [
            'full_name' => 'Phạm Xuân Nhật',
            'phone' => '0912345678',
            'shipping_address' => '302 Cầu Giấy, Hà Nội',
            'payment_method' => 'cod',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('account.orders.show', $order->id));

        $this->assertSame($expectedTotal, $order->total_amount);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, $cart->items()->count());
    }

    // Đặt vượt tồn kho -> rollback, không tạo đơn và giữ nguyên tồn kho
    public function test_checkout_rolls_back_when_stock_is_insufficient()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 300000, 'stock_quantity' => 2]);
        $cart = $user->getOrCreateCart();
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'price' => $product->price,
        ]);

        $response = $this->actingAs($user)
            ->from('/thanh-toan')
            ->post('/thanh-toan', [
                'full_name' => 'Khách Mua Quá Tồn',
                'phone' => '0912345678',
                'shipping_address' => 'Hà Nội',
                'payment_method' => 'cod',
            ]);

        $response->assertRedirect('/thanh-toan');
        $response->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    // Từ chối voucher hết hạn, áp dụng đúng cho voucher hợp lệ
    public function test_checkout_applies_valid_voucher_and_rejects_expired_voucher()
    {
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 500000, 'stock_quantity' => 5]);
        $subTotal = $product->effective_price;
        $expectedDiscount = round($subTotal * 10 / 100, 0, PHP_ROUND_HALF_EVEN);
        $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $subTotal,
        ]);

        Voucher::create([
            'code' => 'EXPIRED10',
            'discount_amount' => 50000,
            'discount_type' => 'fixed',
            'min_order_amount' => 100000,
            'expiry_date' => now()->subDay(),
            'is_active' => true,
        ]);

        Voucher::create([
            'code' => 'SALE10',
            'discount_amount' => 10,
            'discount_type' => 'percentage',
            'min_order_amount' => 200000,
            'expiry_date' => now()->addDays(5),
            'is_active' => true,
        ]);

        // Mã hết hạn -> báo lỗi, không tạo đơn
        $this->actingAs($user)
            ->from('/thanh-toan')
            ->post('/thanh-toan', [
                'full_name' => 'Khách Test',
                'phone' => '0912345678',
                'shipping_address' => 'Hà Nội',
                'payment_method' => 'cod',
                'voucher_code' => 'EXPIRED10',
            ])
            ->assertRedirect('/thanh-toan')
            ->assertSessionHas('error');
        $this->assertSame(0, Order::count());

        // Mã hợp lệ -> tạo đơn và trừ đúng tiền giảm
        $this->actingAs($user)
            ->post('/thanh-toan', [
                'full_name' => 'Khách Test',
                'phone' => '0912345678',
                'shipping_address' => 'Hà Nội',
                'payment_method' => 'cod',
                'voucher_code' => 'SALE10',
            ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('SALE10', $order->voucher_code);
        $this->assertSame($expectedDiscount, $order->discount_amount);
        $this->assertSame($subTotal - $expectedDiscount, $order->total_amount);
    }
}
