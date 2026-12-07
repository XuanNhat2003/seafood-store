<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Kiểm thử luồng tích hợp cổng thanh toán VNPay ở mức HTTP/Route (Feature Test):
 * - Endpoint IPN (/api/vnpay-ipn): kiểm tra chữ ký, kiểm tra đơn hàng/số tiền, xác nhận thanh toán,
 *   xử lý gọi trùng lặp (idempotency) và xử lý giao dịch thất bại.
 * - Endpoint Return URL (/thanh-toan/vnpay-return): cập nhật trạng thái và điều hướng khách về trang chi tiết đơn.
 */
class VnpayFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $hashSecret = 'TEST_VNPAY_SECRET_KEY_123456';

    /**
     * Cấu hình mã website (tmn_code), khóa bí mật (hash_secret) giả lập của VNPay và tắt gửi mail thật.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('vnpay.tmn_code', 'TESTTMN01');
        Config::set('vnpay.hash_secret', $this->hashSecret);
        Config::set('mail.default', 'array');
    }

    /**
     * Hàm tiện ích: tạo một đơn hàng mẫu dùng phương thức thanh toán VNPay ở trạng thái chưa thanh toán (unpaid).
     */
    private function createVnpayOrder(float $amount = 400000): Order
    {
        $user = $this->createUser();

        return Order::create([
            'user_id' => $user->id,
            'order_code' => 'DH261130099',
            'full_name' => 'Khách VNPay',
            'phone' => '0909999888',
            'shipping_address' => '302 Cầu Giấy, Hà Nội',
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'sub_total' => $amount,
            'discount_amount' => 0,
            'total_amount' => $amount,
            'vnpay_txn_ref' => 'DH261130099_150000',
        ]);
    }

    /**
     * Hàm tiện ích: sắp xếp tham số theo thứ tự A-Z và tạo chữ ký bảo mật HMAC-SHA512 (vnp_SecureHash)
     * đúng theo chuẩn VNPay để giả lập dữ liệu callback hợp lệ từ VNPay gửi về.
     */
    private function signQuery(array $params): array
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = urlencode($key) . '=' . urlencode($value);
        }
        $params['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $parts), $this->hashSecret);

        return $params;
    }

    /**
     * Kiểm tra IPN từ chối khi chữ ký bảo mật (vnp_SecureHash) bị giả mạo / sai lệch:
     * - Trả về mã RspCode = '97' (Invalid signature).
     * - Trạng thái thanh toán của đơn hàng vẫn giữ nguyên là 'unpaid'.
     */
    public function test_ipn_rejects_invalid_signature()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000', // VNPay nhân 100 (400.000 VND -> 40000000)
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        // Cố tình sửa chữ ký thành giá trị sai
        $params['vnp_SecureHash'] = 'tampered_signature';

        $response = $this->getJson('/api/vnpay-ipn?' . http_build_query($params));

        $response->assertStatus(200)
            ->assertJson(['RspCode' => '97', 'Message' => 'Invalid signature']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    /**
     * Kiểm tra IPN trả về đúng mã lỗi theo chuẩn VNPay khi:
     * - Mã giao dịch (vnp_TxnRef) không khớp đơn hàng nào -> RspCode = '01' (Order not found).
     * - Số tiền VNPay gửi về không khớp tổng tiền đơn hàng -> RspCode = '04' (Invalid amount) và đơn vẫn 'unpaid'.
     */
    public function test_ipn_returns_order_not_found_and_invalid_amount_codes()
    {
        $order = $this->createVnpayOrder(400000);

        // TH1: Mã giao dịch không tồn tại -> trả về mã 01
        $notFoundParams = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => 'NON_EXISTENT_TXN',
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->getJson('/api/vnpay-ipn?' . http_build_query($notFoundParams))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '01', 'Message' => 'Order not found']);

        // TH2: Số tiền không khớp (đơn 400k nhưng callback báo 100k) -> trả về mã 04
        $badAmountParams = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '10000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->getJson('/api/vnpay-ipn?' . http_build_query($badAmountParams))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '04', 'Message' => 'Invalid amount']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    /**
     * Kiểm tra IPN xác nhận thanh toán thành công và chống xử lý trùng lặp (Idempotency):
     * - Lần 1: VNPay báo thành công (ResponseCode = 00) -> trả về RspCode = '00',
     *   đơn hàng chuyển sang 'paid', lưu mã giao dịch VNPay, mã ngân hàng và thời gian thanh toán (paid_at).
     * - Lần 2: VNPay gửi lặp lại cùng một request IPN -> trả về RspCode = '02' (Order already confirmed),
     *   không xử lý lại lần nữa.
     */
    public function test_ipn_confirms_payment_and_handles_duplicate_callback_idempotently()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '99887766',
            'vnp_BankCode' => 'NCB',
        ]);
        $query = http_build_query($params);

        // Lần 1: IPN xác nhận thanh toán thành công -> trả mã 00
        $this->getJson('/api/vnpay-ipn?' . $query)
            ->assertStatus(200)
            ->assertJson(['RspCode' => '00', 'Message' => 'Confirm Success']);

        // Kiểm tra dữ liệu thanh toán đã được lưu vào đơn hàng
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('99887766', $order->vnpay_transaction_no);
        $this->assertSame('NCB', $order->vnpay_bank_code);
        $this->assertNotNull($order->paid_at);

        // Lần 2: VNPay gửi lặp IPN -> trả mã 02 (đơn đã được xác nhận trước đó)
        $this->getJson('/api/vnpay-ipn?' . $query)
            ->assertStatus(200)
            ->assertJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);
    }

    /**
     * Kiểm tra IPN khi giao dịch phía VNPay thất bại hoặc khách hủy thanh toán (ResponseCode = '24'):
     * - Merchant vẫn trả về RspCode = '00' để báo cho VNPay biết đã nhận thông báo thành công (đúng chuẩn VNPay).
     * - Trạng thái đơn hàng vẫn giữ nguyên là 'unpaid'.
     */
    public function test_ipn_keeps_order_unpaid_when_payment_failed()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '24', // Mã 24: Khách hàng hủy giao dịch
            'vnp_TransactionStatus' => '02',
        ]);

        // Theo chuẩn VNPay IPN, merchant trả RspCode 00 để xác nhận đã nhận thông báo
        $this->getJson('/api/vnpay-ipn?' . http_build_query($params))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '00']);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    /**
     * Kiểm tra luồng Return URL (/thanh-toan/vnpay-return) khi khách hàng được VNPay chuyển về lại web:
     * - Cập nhật đơn hàng sang trạng thái đã thanh toán ('paid').
     * - Chuyển hướng khách về trang chi tiết đơn hàng kèm thông báo thành công (session success).
     */
    public function test_return_url_marks_order_paid_and_redirects_to_order_detail()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '11223344',
            'vnp_BankCode' => 'NCB',
        ]);

        $response = $this->actingAs($order->user)
            ->get('/thanh-toan/vnpay-return?' . http_build_query($params));

        $response->assertRedirect(route('account.orders.show', $order->id));
        $response->assertSessionHas('success');
        $this->assertSame('paid', $order->fresh()->payment_status);
    }
}
