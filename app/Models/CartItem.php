<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng cart_items: từng sản phẩm và số lượng nằm trong giỏ hàng
class CartItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['cart_id', 'product_id', 'quantity', 'price'];

    protected $casts = [
        'quantity' => 'integer',
        'price'    => 'float',
    ];

    public function cart()
    {
        // Quan hệ nhiều-1: dòng sản phẩm thuộc về 1 giỏ hàng
        return $this->belongsTo(Cart::class);
    }

    public function product()
    {
        // Quan hệ nhiều-1: liên kết tới sản phẩm tương ứng
        return $this->belongsTo(Product::class);
    }

    /** Thành tiền theo giá hiện tại của sản phẩm (giống CartItemDto.Subtotal) */
    public function getSubtotalAttribute()
    {
        return $this->product->effective_price * $this->quantity;
    }
}
