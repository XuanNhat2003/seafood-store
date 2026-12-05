<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng vouchers: mã giảm giá (giảm theo % hoặc số tiền cố định)
class Voucher extends Model
{
    protected $fillable = [
        'code', 'discount_amount', 'discount_type', 'min_order_amount', 'expiry_date', 'is_active',
    ];

    protected $casts = [
        'discount_amount'  => 'float',
        'min_order_amount' => 'float',
        'expiry_date'      => 'datetime',
        'is_active'        => 'boolean',
    ];

    public static function findByCode($code)
    {
        // Tìm voucher theo mã (không phân biệt chữ hoa/thường)
        $code = strtoupper(trim((string) $code));
        return static::whereRaw('UPPER(code) = ?', [$code])->first();
    }

    /** Lấy danh sách mã giảm giá đang hoạt động và chưa hết hạn */
    public static function available()
    {
        return static::where('is_active', true)
            ->where('expiry_date', '>=', now())
            ->orderBy('min_order_amount')
            ->orderBy('expiry_date')
            ->get();
    }

    /** Nhãn mức giảm ngắn gọn (VD: "Giảm 10%" hoặc "Giảm 50.000 ₫") */
    public function getDiscountLabelAttribute()
    {
        if ($this->discount_type === 'percentage') {
            $pct = rtrim(rtrim(number_format($this->discount_amount, 2, '.', ''), '0'), '.');
            return 'Giảm ' . $pct . '%';
        }
        return 'Giảm ' . format_price($this->discount_amount);
    }

    /** Nhãn điều kiện đơn hàng tối thiểu */
    public function getConditionLabelAttribute()
    {
        if ((float) $this->min_order_amount > 0) {
            return 'Đơn tối thiểu ' . format_price($this->min_order_amount);
        }
        return 'Áp dụng cho mọi đơn hàng';
    }

    /**
     * Kiểm tra voucher với số tiền đơn hàng (port VoucherHelper.Evaluate).
     * Trả về ['valid' => bool, 'message' => string, 'discount' => float]
     */
    public static function evaluate($voucher, $orderAmount)
    {
        if (! $voucher) {
            return ['valid' => false, 'message' => 'Mã giảm giá không tồn tại.', 'discount' => 0];
        }
        if (! $voucher->is_active) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã ngừng hoạt động.', 'discount' => 0];
        }
        if ($voucher->expiry_date->lt(now())) {
            return ['valid' => false, 'message' => 'Mã giảm giá đã hết hạn.', 'discount' => 0];
        }
        if ($orderAmount < $voucher->min_order_amount) {
            return [
                'valid'    => false,
                'message'  => 'Đơn hàng tối thiểu ' . number_format($voucher->min_order_amount, 0, ',', '.') . 'đ để dùng mã này.',
                'discount' => 0,
            ];
        }

        $discount = $voucher->discount_type === 'percentage'
            ? round($orderAmount * $voucher->discount_amount / 100, 0, PHP_ROUND_HALF_EVEN) // giống Math.Round của .NET
            : $voucher->discount_amount;

        if ($discount > $orderAmount) {
            $discount = $orderAmount;
        }

        return ['valid' => true, 'message' => 'Áp dụng mã giảm giá thành công.', 'discount' => (float) $discount];
    }
}
