<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng product_images: thư viện ảnh phụ và ảnh chính của từng sản phẩm
class ProductImage extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'image_url', 'is_primary', 'sort_order'];

    protected $casts = [
        'is_primary' => 'boolean',
        'sort_order' => 'integer',
        'product_id' => 'integer',
    ];

    public function product()
    {
        // Quan hệ nhiều-1: ảnh thuộc về 1 sản phẩm
        return $this->belongsTo(Product::class);
    }
}
