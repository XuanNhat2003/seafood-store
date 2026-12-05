<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng contacts: tin nhắn liên hệ khách hàng gửi từ trang Liên hệ
class Contact extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'message', 'is_read'];

    protected $casts = [
        'is_read' => 'boolean',
    ];
}
