<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm thử cơ bản (Smoke Test) đảm bảo ứng dụng khởi động và tải trang chủ thành công.
 */
class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Kiểm tra trang chủ ('/') hoạt động bình thường và trả về mã HTTP 200.
     */
    public function test_home_page_loads_successfully()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
