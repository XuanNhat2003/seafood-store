<?php

namespace Tests;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        url()->forceRootUrl('http://localhost');
    }

    // Tạo user mẫu cho test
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

    // Tạo danh mục và sản phẩm mẫu cho test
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
