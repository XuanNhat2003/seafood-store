<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

/**
 * Kiểm thử đơn vị (Unit Test) trực tiếp cho lớp VnpayService:
 * - Tạo URL thanh toán VNPay (định dạng số tiền, chuẩn hóa IP, tạo mã giao dịch và ký chữ ký).
 * - Xác minh chữ ký bảo mật (verify): chấp nhận chữ ký đúng, từ chối chữ ký bị sửa hoặc thiếu.
 * - Xử lý kết quả giao dịch (applyResult): đầy đủ 5 tình huống (không thấy đơn, sai tiền, thất bại, thành công, lặp lại).
 */
class VnpayServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $hashSecret = 'TEST_VNPAY_SECRET_KEY_123456';

    /**
     * Thiết lập cấu hình VNPay sandbox giả lập trước mỗi bài test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('vnpay.tmn_code', 'TESTTMN01');
        Config::set('vnpay.hash_secret', $this->hashSecret);
        Config::set('vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
        Config::set('vnpay.return_url', 'http://localhost/thanh-toan/vnpay-return');
    }

    /**
     * Hàm tiện ích: ký mảng tham số bằng HMAC-SHA512 để tạo chữ ký vnp_SecureHash hợp lệ.
     */
    private function signParams(array $params): array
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
     * Hàm tiện ích: tạo đơn hàng mẫu thanh toán qua VNPay ở trạng thái chưa thanh toán (unpaid).
     */
    private function createOrder(float $totalAmount = 500000): Order
    {
        $user = $this->createUser();

        return Order::create([
            'user_id' => $user->id,
            'order_code' => 'DH261130001',
            'full_name' => 'Nguyễn Văn Test',
            'phone' => '0901234567',
            'shipping_address' => '302 Cầu Giấy, Hà Nội',
            'payment_method' => 'vnpay',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'sub_total' => $totalAmount,
            'discount_amount' => 0,
            'total_amount' => $totalAmount,
            'vnpay_txn_ref' => 'DH261130001_120000',
        ]);
    }

    /**
     * Kiểm tra hàm createPaymentUrl():
     * - Sinh và lưu mã tham chiếu giao dịch (vnpay_txn_ref) vào đơn hàng.
     * - Quy đổi đúng số tiền sang đơn vị VNPay (nhân 100: 250.000 -> 25000000).
     * - Chuẩn hóa IPv6 loopback '::1' thành IPv4 '127.0.0.1' để VNPay chấp nhận.
     * - URL tạo ra có chữ ký vnp_SecureHash hợp lệ khi kiểm tra lại bằng verify().
     */
    public function test_create_payment_url_sets_txn_ref_and_valid_signature()
    {
        $order = $this->createOrder(250000);
        $service = new VnpayService();

        $url = $service->createPaymentUrl($order, '::1');
        $parsed = parse_url($url);
        parse_str($parsed['query'], $query);

        $this->assertNotEmpty($order->fresh()->vnpay_txn_ref);
        $this->assertSame('25000000', $query['vnp_Amount']);
        $this->assertSame('127.0.0.1', $query['vnp_IpAddr']);
        $this->assertTrue($service->verify($query));
    }

    /**
     * Kiểm tra hàm verify() xác thực chữ ký bảo mật:
     * - Trả về true nếu dữ liệu và chữ ký khớp nhau.
     * - Trả về false nếu dữ liệu bị thay đổi sau khi ký (ví dụ sửa vnp_Amount).
     * - Trả về false nếu thiếu tham số vnp_SecureHash.
     */
    public function test_verify_rejects_tampered_or_missing_signature()
    {
        $service = new VnpayService();
        $valid = $this->signParams([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_Amount' => '50000000',
            'vnp_TxnRef' => 'DH261130001_120000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);

        // Chữ ký hợp lệ -> true
        $this->assertTrue($service->verify($valid));

        // Dữ liệu bị chỉnh sửa số tiền -> false
        $tamperedAmount = $valid;
        $tamperedAmount['vnp_Amount'] = '100000';
        $this->assertFalse($service->verify($tamperedAmount));

        // Thiếu chữ ký vnp_SecureHash -> false
        $missingHash = $valid;
        unset($missingHash['vnp_SecureHash']);
        $this->assertFalse($service->verify($missingHash));
    }

    /**
     * Kiểm tra hàm applyResult() xử lý đủ 5 kịch bản kết quả thanh toán và tính idempotency:
     * 1. not_found: không tìm thấy đơn hàng theo vnp_TxnRef.
     * 2. invalid_amount: số tiền không khớp với tổng tiền của đơn hàng.
     * 3. failed: giao dịch thất bại -> giữ nguyên trạng thái 'unpaid'.
     * 4. ok: giao dịch thành công -> chuyển sang 'paid' và ghi nhận thời gian paid_at.
     * 5. already: callback lặp lại cho đơn đã thanh toán -> trả về 'already', không xử lý lại.
     */
    public function test_apply_result_handles_all_outcomes_and_idempotency()
    {
        $order = $this->createOrder(500000);
        $service = new VnpayService();

        // TH1: Đơn hàng không tồn tại -> trả về [null, 'not_found']
        [$notFound, $code] = $service->applyResult(['vnp_TxnRef' => 'UNKNOWN']);
        $this->assertNull($notFound);
        $this->assertSame('not_found', $code);

        // TH2: Số tiền không khớp -> trả về [$order, 'invalid_amount']
        [$badAmount, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '1000',
        ]);
        $this->assertSame($order->id, $badAmount->id);
        $this->assertSame('invalid_amount', $code);

        // TH3: Thanh toán thất bại (ResponseCode = 24) -> trả về 'failed', đơn vẫn unpaid
        [$failedOrder, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '50000000',
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ]);
        $this->assertSame('failed', $code);
        $this->assertSame('unpaid', $failedOrder->fresh()->payment_status);

        // TH4: Thanh toán thành công (ResponseCode = 00) -> trả về 'ok', cập nhật paid và paid_at
        [$okOrder, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '50000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '14567890',
            'vnp_BankCode' => 'NCB',
        ]);
        $this->assertSame('ok', $code);
        $this->assertSame('paid', $okOrder->payment_status);
        $this->assertNotNull($okOrder->paid_at);

        // TH5: Gọi lặp lại cho đơn đã thanh toán -> trả về 'already', trạng thái vẫn là paid
        [$alreadyOrder, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '50000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->assertSame('already', $code);
        $this->assertSame('paid', $alreadyOrder->payment_status);
    }
}
