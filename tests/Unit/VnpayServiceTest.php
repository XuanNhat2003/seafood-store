<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\VnpayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class VnpayServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $hashSecret = 'TEST_VNPAY_SECRET_KEY_123456';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('vnpay.tmn_code', 'TESTTMN01');
        Config::set('vnpay.hash_secret', $this->hashSecret);
        Config::set('vnpay.url', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html');
        Config::set('vnpay.return_url', 'http://localhost/thanh-toan/vnpay-return');
    }

    private function signParams(array $params): array
    // chữ ký bị sửa, web trả về mã 97, đơn chưa thanh toán 
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = urlencode($key) . '=' . urlencode($value);
        }
        $params['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $parts), $this->hashSecret);

        return $params;
    }

    private function createOrder(float $totalAmount = 500000): Order
    // tạo đơn hàng mẫu để kiểm tra chữ ký và xác minh 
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

    public function test_create_payment_url_sets_txn_ref_and_valid_signature()
    // taọ URL thanh toán và chữ ký hợp lệ 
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

    public function test_verify_rejects_tampered_or_missing_signature()
    // chữ ký hợp lệ, chữ ký bị sửa và chữ ký bị thiếu 
    {
        $service = new VnpayService();
        $valid = $this->signParams([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_Amount' => '50000000',
            'vnp_TxnRef' => 'DH261130001_120000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);

        $this->assertTrue($service->verify($valid));

        $tamperedAmount = $valid;
        $tamperedAmount['vnp_Amount'] = '100000';
        $this->assertFalse($service->verify($tamperedAmount));

        $missingHash = $valid;
        unset($missingHash['vnp_SecureHash']);
        $this->assertFalse($service->verify($missingHash));
    }

    public function test_apply_result_handles_all_outcomes_and_idempotency()
    // kiểm tra các kết quả
    {
        $order = $this->createOrder(500000);
        $service = new VnpayService();
        // TH1: đơn hàng không tồn tại 
        [$notFound, $code] = $service->applyResult(['vnp_TxnRef' => 'UNKNOWN']);
        $this->assertNull($notFound);
        $this->assertSame('not_found', $code);
        // TH2: số tiền không khớp 
        [$badAmount, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '1000',
        ]);
        $this->assertSame($order->id, $badAmount->id);
        $this->assertSame('invalid_amount', $code);
        //TH3: thanh toán thất bại 
        [$failedOrder, $code] = $service->applyResult([
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '50000000',
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ]);
        $this->assertSame('failed', $code);
        $this->assertSame('unpaid', $failedOrder->fresh()->payment_status);
        //TH4: thanh toán thành công 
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
        // TH5: callback lặp lại, không thay đổi trạng thái đơn hàng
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
