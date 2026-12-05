<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng reviews: đánh giá sao và nhận xét của khách hàng về sản phẩm
class Review extends Model
{
    protected $fillable = ['product_id', 'user_id', 'user_name', 'rating', 'comment', 'is_approved'];

    protected $casts = [
        'rating'      => 'integer',
        'is_approved' => 'boolean',
    ];

    public function product()
    {
        // Quan hệ nhiều-1: sản phẩm được đánh giá
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        // Quan hệ nhiều-1: khách hàng viết đánh giá
        return $this->belongsTo(User::class);
    }
}
