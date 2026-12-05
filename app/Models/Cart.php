<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng carts: giỏ hàng của từng khách hàng
class Cart extends Model
{
    protected $fillable = ['user_id'];

    public function user()
    {
        // Quan hệ nhiều-1: giỏ hàng thuộc về 1 người dùng
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        // Quan hệ 1-nhiều: danh sách các dòng sản phẩm trong giỏ
        return $this->hasMany(CartItem::class);
    }

    /** Dữ liệu giỏ hàng dạng mảng (tương đương CartDto) để trả JSON */
    public function toCartArray()
    {
        $items = $this->items()->with('product')->orderBy('id')->get()->map(function (CartItem $ci) {
            return [
                'id'           => $ci->id,
                'productId'    => $ci->product_id,
                'productName'  => $ci->product->name,
                'productImage' => img_url($ci->product->image_url),
                'price'          => $ci->product->price,
                'salePrice'      => $ci->product->is_golden_hour_active ? $ci->product->golden_hour_price : null,
                'effectivePrice' => $ci->product->effective_price,
                'quantity'     => $ci->quantity,
                'stockQuantity' => (int) $ci->product->stock_quantity,
                'unit'         => $ci->product->unit,
                'subtotal'     => $ci->subtotal,
            ];
        });

        return [
            'id'          => $this->id,
            'items'       => $items->values()->all(),
            'totalAmount' => $items->sum('subtotal'),
            'totalItems'  => $items->sum('quantity'),
        ];
    }
}
