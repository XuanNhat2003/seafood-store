<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm thử chức năng xác thực (Authentication) và phân quyền truy cập (Authorization)
 * cho các nhóm đối tượng: Khách ghé thăm (Guest), Khách hàng (Customer), Nhân viên (Staff), Quản trị viên (Admin).
 */
class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase; // Reset lại database sạch sau mỗi test case


    // Khách truy cập /gio-hang hoặc /thanh-toan, hệ thống phải chuyển hướng (redirect) về /dang-nhap.
    public function test_guest_is_redirected_from_protected_customer_routes()
    {
        $this->get('/gio-hang')->assertRedirect('/dang-nhap');
        $this->get('/thanh-toan')->assertRedirect('/dang-nhap');
    }

    /**
     * Kiểm tra khách hàng (role = customer) không thể truy cập trang quản trị (/admin).
     * Hệ thống phải chặn và chuyển hướng về trang đăng nhập admin (/admin/login).
     */
    public function test_customer_cannot_access_admin_routes()
    {
        $customer = $this->createUser(['role' => 'customer']);

        $this->actingAs($customer)
            ->get('/admin')
            ->assertRedirect('/admin/login');
    }

    /**
     * Kiểm tra quyền của nhân viên (role = staff):
     * - Được phép truy cập các trang vận hành như quản lý đơn hàng (/admin/orders -> HTTP 200).
     * - Không được truy cập các trang chỉ dành riêng cho Admin như báo cáo (/admin/reports)
     *   và quản lý người dùng (/admin/users) -> bị đẩy về /admin.
     */
    public function test_staff_can_access_operations_but_not_admin_only_routes()
    {
        $staff = $this->createUser(['role' => 'staff']);

        // Trang vận hành: nhân viên được phép vào
        $this->actingAs($staff)->get('/admin/orders')->assertStatus(200);
        // Trang chỉ dành cho admin: nhân viên bị chặn và redirect về /admin
        $this->actingAs($staff)->get('/admin/reports')->assertRedirect('/admin');
        $this->actingAs($staff)->get('/admin/users')->assertRedirect('/admin');
    }

    /**
     * Kiểm tra quản trị viên (role = admin) có toàn quyền truy cập các trang dành riêng cho admin
     * như báo cáo (/admin/reports) và quản lý người dùng (/admin/users) -> trả về HTTP 200.
     */
    public function test_admin_can_access_admin_only_routes()
    {
        $admin = $this->createUser(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/reports')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
    }
}
