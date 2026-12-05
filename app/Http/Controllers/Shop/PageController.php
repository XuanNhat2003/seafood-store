<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\GoldenHourService;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function about()
    {
        // Hiển thị trang giới thiệu cửa hàng
        return view('shop.about');
    }

    public function promotions()
    {
        // Hiển thị trang khuyến mãi (giờ vàng và danh sách voucher đang có hiệu lực)
        $u = auth()->user();
        $hasCartItems = $u && $u->role !== 'admin' && $u->cart && $u->cart->items()->exists();

        $goldenStatus = GoldenHourService::status();
        $goldenProducts = GoldenHourService::products();

        return view('shop.promotions', [
            'goldenStatus'   => $goldenStatus,
            'goldenProducts' => $goldenProducts,
            'vouchers'       => Voucher::available(),
            'hasCartItems'   => $hasCartItems,
        ]);
    }

    public function news()
    {
        // Hiển thị trang tin tức / cẩm nang hải sản
        return view('shop.news');
    }

    public function contact()
    {
        // Hiển thị trang liên hệ
        return view('shop.contact');
    }

    public function submitContact(Request $request)
    {
        // Lưu tin nhắn liên hệ của khách hàng vào cơ sở dữ liệu
        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'phone'   => 'nullable|string|max:30',
            'message' => 'required|string',
        ], [
            'name.required'    => 'Vui lòng điền đầy đủ họ tên, email và nội dung',
            'email.required'   => 'Vui lòng điền đầy đủ họ tên, email và nội dung',
            'message.required' => 'Vui lòng điền đầy đủ họ tên, email và nội dung',
            'email.email'      => 'Email không hợp lệ',
        ]);

        Contact::create($data + ['is_read' => false]);

        return redirect()->route('contact')->with('success', 'Gửi liên hệ thành công! Chúng tôi sẽ phản hồi sớm.');
    }
}
