<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class VnpayFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $hashSecret = 'TEST_VNPAY_SECRET_KEY_123456';

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('vnpay.tmn_code', 'TESTTMN01');
        Config::set('vnpay.hash_secret', $this->hashSecret);
        Config::set('mail.default', 'array');
    }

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
    //Giả lập chữ ký bị sửa → kiểm tra web trả về RspCode: '97' và đơn vẫn là unpaid.
    public function test_ipn_rejects_invalid_signature()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $params['vnp_SecureHash'] = 'tampered_signature';

        $response = $this->getJson('/api/vnpay-ipn?' . http_build_query($params));
        // sai chữ ký trả mã 97, đơn chưa thanh toán 
        $response->assertStatus(200)
            ->assertJson(['RspCode' => '97', 'Message' => 'Invalid signature']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_ipn_returns_order_not_found_and_invalid_amount_codes()
    {
        $order = $this->createVnpayOrder(400000);

        $notFoundParams = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => 'NON_EXISTENT_TXN',
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]); //mã dơn không tồn tại trả 01 
        $this->getJson('/api/vnpay-ipn?' . http_build_query($notFoundParams))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '01', 'Message' => 'Order not found']);

        $badAmountParams = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '10000000',
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]); // số tiền không khớp trả 04 
        $this->getJson('/api/vnpay-ipn?' . http_build_query($badAmountParams))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '04', 'Message' => 'Invalid amount']);
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    //Giả lập VNPay gọi 2 lần giống nhau → lần 1 trả RspCode: '00', lần 2 trả RspCode: '02'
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

        // Lần 1: IPN xác nhận thanh toán thành công trả mã 00 
        $this->getJson('/api/vnpay-ipn?' . $query)
            ->assertStatus(200)
            ->assertJson(['RspCode' => '00', 'Message' => 'Confirm Success']);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('99887766', $order->vnpay_transaction_no);
        $this->assertSame('NCB', $order->vnpay_bank_code);
        $this->assertNotNull($order->paid_at);

        // Lần 2: VNPay gửi lặp IPN -> trả 02 ( đơn đã được xác nhận , không cần xử lý lại)
        $this->getJson('/api/vnpay-ipn?' . $query)
            ->assertStatus(200)
            ->assertJson(['RspCode' => '02', 'Message' => 'Order already confirmed']);
    }

    public function test_ipn_keeps_order_unpaid_when_payment_failed()
    {
        $order = $this->createVnpayOrder(400000);
        $params = $this->signQuery([
            'vnp_TmnCode' => 'TESTTMN01',
            'vnp_TxnRef' => $order->vnpay_txn_ref,
            'vnp_Amount' => '40000000',
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ]);

        // Theo chuẩn VNPay IPN, merchant trả RspCode 00 để xác nhận đã nhận thông báo
        $this->getJson('/api/vnpay-ipn?' . http_build_query($params))
            ->assertStatus(200)
            ->assertJson(['RspCode' => '00']);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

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
