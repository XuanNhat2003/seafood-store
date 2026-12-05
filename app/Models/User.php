<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Model bảng users: tài khoản người dùng (khách hàng, nhân viên, quản trị viên)
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'email', 'password', 'full_name', 'phone', 'address', 'role', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function isAdmin()
    {
        // Kiểm tra vai trò quản trị viên tối cao (admin)
        return $this->role === 'admin';
    }

    public function isStaff()
    {
        // Kiểm tra vai trò nhân viên cửa hàng (staff)
        return $this->role === 'staff';
    }

    /** Có quyền vào trang quản trị (Admin hoặc Nhân viên) */
    public function canAccessAdmin()
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function isCustomer()
    {
        // Kiểm tra vai trò khách hàng thông thường (customer)
        return $this->role === 'customer';
    }

    public function cart()
    {
        // Quan hệ 1-1: mỗi người dùng có 1 giỏ hàng
        return $this->hasOne(Cart::class);
    }

    public function orders()
    {
        // Quan hệ 1-nhiều: danh sách đơn hàng người dùng đã đặt
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        // Quan hệ 1-nhiều: danh sách đánh giá người dùng đã gửi
        return $this->hasMany(Review::class);
    }

    /** Đã mua và nhận (đơn "delivered") sản phẩm này chưa — điều kiện để được đánh giá */
    public function hasPurchased($productId)
    {
        return $this->orders()->where('status', 'delivered')
            ->whereHas('items', function ($q) use ($productId) {
                $q->where('product_id', $productId);
            })->exists();
    }

    /** Lấy (hoặc tạo) giỏ hàng của user */
    public function getOrCreateCart()
    {
        if (! $this->cart) {
            $this->setRelation('cart', $this->cart()->firstOrCreate([]));
        }

        return $this->cart;
    }

    /** "KH001" như trang quản trị người dùng */
    public function getCustomerCodeAttribute()
    {
        return 'KH' . str_pad($this->id, 3, '0', STR_PAD_LEFT);
    }
}
