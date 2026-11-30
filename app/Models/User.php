<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
        return $this->role === 'admin';
    }

    public function isStaff()
    {
        return $this->role === 'staff';
    }

    /** Có quyền vào trang quản trị (Admin hoặc Nhân viên) */
    public function canAccessAdmin()
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    public function isCustomer()
    {
        return $this->role === 'customer';
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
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
