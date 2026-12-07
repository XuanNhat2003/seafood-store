<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Voucher;
use App\Services\GoldenHourService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Kiểm thử luồng Đặt hàng & Thanh toán (Checkout):
 * - Thanh toán COD thành công (tạo đơn, trừ tồn kho, làm trống giỏ hàng).
 * - Rollback giao dịch khi đặt vượt quá tồn kho.
 * - Áp dụng mã giảm giá (voucher) hợp lệ và từ chối mã đã hết hạn.
 */
class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cấu hình trước mỗi test:
     * - Chuyển mail driver sang 'array' để không gửi email thật khi chạy test.
     * - Xóa cache của GoldenHourService (giờ vàng giảm giá) để kết quả tính giá luôn chính xác.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('mail.default', 'array');
        GoldenHourService::clearCache();
    }

    /**
     * Kiểm tra luồng thanh toán COD (thanh toán khi nhận hàng) thành công:
     * - Tạo mới đơn hàng với đúng tổng tiền, phương thức 'cod', trạng thái 'unpaid'.
     * - Chuyển hướng người dùng sang trang chi tiết đơn hàng vừa tạo.
     * - Trừ đúng số lượng tồn kho của sản phẩm (8 - 3 = 5).
     * - Xóa sạch các sản phẩm trong giỏ hàng sau khi đặt thành công.
     */
    public function test_cod_checkout_creates_order_decrements_stock_and_clears_cart()
    {
        // Chuẩn bị: sản phẩm giá 250k, tồn kho 8; thêm 3 cái vào giỏ
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 250000, 'stock_quantity' => 8]);
        $expectedTotal = $product->effective_price * 3;
        $cart = $user->getOrCreateCart();
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'price' => $product->effective_price,
        ]);

        // Thực hiện: gửi form đặt hàng COD
        $response = $this->actingAs($user)->post('/thanh-toan', [
            'full_name' => 'Phạm Xuân Nhật',
            'phone' => '0912345678',
            'shipping_address' => '302 Cầu Giấy, Hà Nội',
            'payment_method' => 'cod',
        ]);

        // Kiểm tra: đơn hàng đã được tạo và redirect tới trang chi tiết đơn hàng
        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('account.orders.show', $order->id));

        // Kiểm tra thông tin đơn hàng, tồn kho bị trừ và giỏ hàng đã trống
        $this->assertSame($expectedTotal, $order->total_amount);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, $cart->items()->count());
    }

    /**
     * Kiểm tra hệ thống rollback (hủy toàn bộ giao dịch) khi thanh toán sản phẩm vượt quá tồn kho:
     * - Redirect ngược lại trang /thanh-toan kèm thông báo lỗi (session error).
     * - Không tạo đơn hàng nào trong DB (Order::count() === 0).
     * - Số lượng tồn kho của sản phẩm vẫn giữ nguyên (không bị trừ nhầm).
     */
    public function test_checkout_rolls_back_when_stock_is_insufficient()
    {
        // Chuẩn bị: tồn kho chỉ có 2 nhưng giỏ hàng có 5
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 300000, 'stock_quantity' => 2]);
        $cart = $user->getOrCreateCart();
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 5,
            'price' => $product->price,
        ]);

        // Thực hiện: cố gắng đặt hàng
        $response = $this->actingAs($user)
            ->from('/thanh-toan')
            ->post('/thanh-toan', [
                'full_name' => 'Khách Mua Quá Tồn',
                'phone' => '0912345678',
                'shipping_address' => 'Hà Nội',
                'payment_method' => 'cod',
            ]);

        // Kiểm tra: báo lỗi, không có đơn hàng được tạo và tồn kho giữ nguyên là 2
        $response->assertRedirect('/thanh-toan');
        $response->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->fresh()->stock_quantity);
    }

    /**
     * Kiểm tra chức năng áp dụng mã giảm giá (Voucher) khi thanh toán:
     * - Trường hợp 1: Dùng mã đã hết hạn (EXPIRED10) -> bị từ chối, báo lỗi, không tạo đơn hàng.
     * - Trường hợp 2: Dùng mã hợp lệ (SALE10 - giảm 10%) -> tạo đơn hàng thành công,
     *   lưu đúng mã voucher, số tiền được giảm và tổng tiền thanh toán sau giảm.
     */
    public function test_checkout_applies_valid_voucher_and_rejects_expired_voucher()
    {
        // Chuẩn bị: sản phẩm giá 500k, tính sẵn số tiền giảm 10% dự kiến
        $user = $this->createUser();
        $product = $this->createProduct(['price' => 500000, 'stock_quantity' => 5]);
        $subTotal = $product->effective_price;
        $expectedDiscount = round($subTotal * 10 / 100, 0, PHP_ROUND_HALF_EVEN);
        $user->getOrCreateCart()->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price' => $subTotal,
        ]);

        // Tạo voucher đã hết hạn (hôm qua)
        Voucher::create([
            'code' => 'EXPIRED10',
            'discount_amount' => 50000,
            'discount_type' => 'fixed',
            'min_order_amount' => 100000,
            'expiry_date' => now()->subDay(),
            'is_active' => true,
        ]);

        // Tạo voucher hợp lệ (còn hạn 5 ngày, giảm 10% cho đơn từ 200k)
        Voucher::create([
            'code' => 'SALE10',
            'discount_amount' => 10,
            'discount_type' => 'percentage',
            'min_order_amount' => 200000,
            'expiry_date' => now()->addDays(5),
            'is_active' => true,
        ]);

        // TH1: Áp dụng mã hết hạn -> phải bị từ chối và không tạo đơn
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

        // TH2: Áp dụng mã hợp lệ -> tạo đơn hàng và trừ tiền giảm giá chính xác
        $this->actingAs($user)
            ->post('/thanh-toan', [
                'full_name' => 'Khách Test',
                'phone' => '0912345678',
                'shipping_address' => 'Hà Nội',
                'payment_method' => 'cod',
                'voucher_code' => 'SALE10',
            ]);

        // Kiểm tra đơn hàng được tạo với mã giảm giá, số tiền giảm và tổng tiền cuối cùng khớp dự kiến
        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertSame('SALE10', $order->voucher_code);
        $this->assertSame($expectedDiscount, $order->discount_amount);
        $this->assertSame($subTotal - $expectedDiscount, $order->total_amount);
    }
}
