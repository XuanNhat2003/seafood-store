<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng order_items: lưu chi tiết từng sản phẩm tại thời điểm đặt đơn
class OrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'product_image', 'quantity', 'price', 'unit',
    ];

    protected $casts = [
        'quantity'   => 'integer',
        'price'      => 'float',
        'product_id' => 'integer',
    ];

    public function order()
    {
        // Quan hệ nhiều-1: dòng chi tiết thuộc về 1 đơn hàng
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        // Quan hệ nhiều-1: sản phẩm gốc (có thể null nếu sản phẩm đã bị xóa)
        return $this->belongsTo(Product::class);
    }

    public function getSubtotalAttribute()
    {
        // Thành tiền của dòng sản phẩm (đơn giá lúc mua × số lượng)
        return $this->price * $this->quantity;
    }

    /** Ưu tiên ảnh hiện tại của sản phẩm, fallback ảnh snapshot lúc đặt */
    public function getDisplayImageAttribute()
    {
        if ($this->product && trim((string) $this->product->image_url) !== '') {
            return $this->product->image_url;
        }
        return $this->product_image;
    }
}
