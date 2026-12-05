<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Model bảng products: thông tin sản phẩm hải sản, giá Giờ Vàng và thư viện ảnh
class Product extends Model
{
    protected $fillable = [
        'category_id', 'product_code', 'name', 'slug', 'description', 'price', 'sale_price',
        'stock_quantity', 'unit', 'image_url', 'is_active', 'is_featured',
    ];

    protected $casts = [
        'price'          => 'float',
        'sale_price'     => 'float',
        'stock_quantity' => 'integer',
        'category_id'    => 'integer',
        'is_active'      => 'boolean',
        'is_featured'    => 'boolean',
    ];

    public function category()
    {
        // Quan hệ nhiều-1: danh mục của sản phẩm
        return $this->belongsTo(Category::class);
    }

    public function images()
    {
        // Quan hệ 1-nhiều: tất cả ảnh trong thư viện của sản phẩm
        return $this->hasMany(ProductImage::class);
    }

    /** Ảnh: chính trước, rồi theo sort_order, id */
    public function orderedImages()
    {
        return $this->hasMany(ProductImage::class)
            ->orderByDesc('is_primary')->orderBy('sort_order')->orderBy('id');
    }

    public function reviews()
    {
        // Quan hệ 1-nhiều: các đánh giá của khách hàng cho sản phẩm này
        return $this->hasMany(Review::class);
    }

    public function cartItems()
    {
        // Quan hệ 1-nhiều: các dòng giỏ hàng đang chứa sản phẩm này
        return $this->hasMany(CartItem::class);
    }

    public function orderItems()
    {
        // Quan hệ 1-nhiều: các dòng đơn hàng đã mua sản phẩm này
        return $this->hasMany(OrderItem::class);
    }

    /** Giá bán bình thường (không dùng giá khuyến mãi thường) */
    public function getBaseEffectivePriceAttribute()
    {
        return (float) $this->price;
    }

    /** Sản phẩm có nằm trong danh sách Giờ vàng không */
    public function getIsGoldenHourItemAttribute()
    {
        return \App\Services\GoldenHourService::isProductIncluded($this->id);
    }

    /** Sản phẩm hiện có đang được áp dụng giá Giờ vàng ngay lúc này không */
    public function getIsGoldenHourActiveAttribute()
    {
        return $this->is_golden_hour_item && \App\Services\GoldenHourService::isActiveNow();
    }

    /** Giá dự kiến/áp dụng trong khung Giờ vàng */
    public function getGoldenHourPriceAttribute()
    {
        return \App\Services\GoldenHourService::goldenPriceFor($this);
    }

    public function getHasSaleAttribute()
    {
        // Sản phẩm có đang giảm giá (trong khung Giờ Vàng) không
        return $this->is_golden_hour_active;
    }

    /** Giá thực tế: giá Giờ vàng nếu đang trong khung giờ, ngược lại giá gốc */
    public function getEffectivePriceAttribute()
    {
        if ($this->is_golden_hour_active) {
            return $this->golden_hour_price;
        }
        return (float) $this->price;
    }

    public function getDiscountPercentAttribute()
    {
        // Phần trăm giảm giá đang áp dụng (0 nếu ngoài Giờ Vàng)
        return $this->is_golden_hour_active
            ? (int) \App\Services\GoldenHourService::settings()['discount_percent']
            : 0;
    }

    public static function uniqueSlug($name, $excludeId = null)
    {
        // Sinh slug URL duy nhất từ tên sản phẩm (tự thêm -2, -3... nếu bị trùng)
        $base = mb_substr(make_slug($name), 0, 180) ?: 'san-pham';
        $slug = $base;
        $suffix = 2;
        while (static::where('slug', $slug)->when($excludeId, function ($q) use ($excludeId) {
            $q->where('id', '!=', $excludeId);
        })->exists()) {
            $slug = $base . '-' . $suffix++;
        }
        return $slug;
    }

    /**
     * Đồng bộ ảnh chính vào bảng product_images (port SyncPrimaryImage).
     */
    public function syncPrimaryImage($imageUrl)
    {
        if (trim((string) $imageUrl) === '') {
            return;
        }
        $url = trim($imageUrl);
        $primary = $this->orderedImages()->first();

        if (! $primary) {
            $this->images()->create(['image_url' => $url, 'is_primary' => true, 'sort_order' => 1]);
            return;
        }

        $primary->image_url = $url;
        $primary->is_primary = true;
        if ($primary->sort_order <= 0) {
            $primary->sort_order = 1;
        }
        $primary->save();

        $this->images()->where('id', '!=', $primary->id)->update(['is_primary' => false]);
    }
}
