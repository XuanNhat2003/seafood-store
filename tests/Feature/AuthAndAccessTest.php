<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_customer_routes()
    //Khách chưa đăng nhập không thể truy cập trang giỏ hàng và thanh toán 
    {
        $this->get('/gio-hang')->assertRedirect('/dang-nhap');
        $this->get('/thanh-toan')->assertRedirect('/dang-nhap');
    }

    public function test_customer_cannot_access_admin_routes()
    {
        $customer = $this->createUser(['role' => 'customer']);
        // Nhân viên không thể truy cập trang quản trị 
        $this->actingAs($customer)
            ->get('/admin')
            ->assertRedirect('/admin/login');
    }

    public function test_staff_can_access_operations_but_not_admin_only_routes()
    {
        $staff = $this->createUser(['role' => 'staff']);
        //Nhân viên có thể truy cập trang danh sách đơn hàng nhưng không thể truy cập các trang dành cho admin
        $this->actingAs($staff)->get('/admin/orders')->assertStatus(200);
        $this->actingAs($staff)->get('/admin/reports')->assertRedirect('/admin');
        $this->actingAs($staff)->get('/admin/users')->assertRedirect('/admin');
    }

    public function test_admin_can_access_admin_only_routes()
    {
        $admin = $this->createUser(['role' => 'admin']);
        // Admin có thể truy cập các trang quản trị -> gửi mã 200
        $this->actingAs($admin)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
    }
}
