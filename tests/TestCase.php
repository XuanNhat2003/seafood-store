<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Lớp TestCase cơ sở cho toàn bộ các bài test trong dự án.
 * Cung cấp các hàm tiện ích (helper) để khởi tạo dữ liệu mẫu như User, Product.
 */
abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Thiết lập môi trường trước mỗi test case.
     * Ép URL gốc về http://localhost để các đường dẫn redirect/route luôn đồng nhất khi chạy test.
     */
    protected function setUp(): void
    {
        parent::setUp();
        url()->forceRootUrl('http://localhost');
    }

    /**
     * Tạo một tài khoản người dùng mẫu trong database (mặc định là vai trò customer, đang hoạt động).
     * Có thể truyền mảng $overrides để ghi đè các thuộc tính như role, email, is_active...
     */
    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'email' => 'user_' . uniqid() . '@example.com',
            'password' => bcrypt('secret123'),
            'full_name' => 'Người Dùng Test',
            'role' => 'customer',
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Tạo một danh mục và sản phẩm mẫu trong database để phục vụ test giỏ hàng, tồn kho, thanh toán.
     * Có thể truyền mảng $overrides để ghi đè giá, số lượng tồn kho, trạng thái is_active...
     */
    protected function createProduct(array $overrides = []): Product
    {
        $category = Category::create([
            'name' => 'Hải sản tươi',
            'slug' => 'hai-san-tuoi-' . uniqid(),
            'is_active' => true,
        ]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'product_code' => 'SP' . mt_rand(10000, 99999),
            'name' => 'Tôm hùm bông',
            'slug' => 'tom-hum-bong-' . uniqid(),
            'price' => 500000,
            'stock_quantity' => 10,
            'unit' => 'kg',
            'is_active' => true,
        ], $overrides));
    }
}
