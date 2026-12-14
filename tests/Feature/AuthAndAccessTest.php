<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Kiểm thử đăng nhập và phân quyền (Guest, Customer, Staff, Admin)
class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    // Khách chưa đăng nhập bị chuyển về /dang-nhap
    public function test_guest_is_redirected_from_protected_customer_routes()
    {
        $this->get('/gio-hang')->assertRedirect('/dang-nhap');
        $this->get('/thanh-toan')->assertRedirect('/dang-nhap');
    }

    // Khách hàng (customer) không được vào /admin
    public function test_customer_cannot_access_admin_routes()
    {
        $customer = $this->createUser(['role' => 'customer']);

        $this->actingAs($customer)
            ->get('/admin')
            ->assertRedirect('/admin/login');
    }

    // Nhân viên (staff) vào được đơn hàng, bị chặn ở báo cáo và quản lý user
    public function test_staff_can_access_operations_but_not_admin_only_routes()
    {
        $staff = $this->createUser(['role' => 'staff']);

        $this->actingAs($staff)->get('/admin/orders')->assertStatus(200);
        $this->actingAs($staff)->get('/admin/reports')->assertRedirect('/admin');
        $this->actingAs($staff)->get('/admin/users')->assertRedirect('/admin');
    }

    // Admin vào được báo cáo và quản lý user
    public function test_admin_can_access_admin_only_routes()
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
    }
}
