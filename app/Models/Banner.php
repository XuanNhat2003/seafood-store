<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng banners: lưu thông tin banner quảng cáo trên trang chủ
class Banner extends Model
{
    protected $fillable = ['title', 'image_url', 'link', 'description', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];
}
