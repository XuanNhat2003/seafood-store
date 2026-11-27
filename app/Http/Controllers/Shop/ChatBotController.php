<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatBotController extends Controller
{
    public function reply(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:500',
        ]);

        $userMessage = trim($request->input('message'));

        
        $products = Product::where('is_active', true)
            ->select('id', 'name', 'price', 'sale_price', 'unit', 'stock_quantity')
            ->take(40) 
            ->get();

        $productListStr = $products->map(function ($p) {
            $priceText = $p->has_sale
                ? number_format($p->effective_price) . 'đ (Giờ vàng, giá gốc ' . number_format($p->price) . 'đ)'
                : number_format($p->price) . 'đ';
            return "- {$p->name}: {$priceText} / {$p->unit} (Còn {$p->stock_quantity})";
        })->implode("\n");

        
        $systemPrompt = "Bạn là trợ lý tư vấn bán hàng thông minh, thân thiện của website 'Hải Sản Tươi Ngon'.\n"
            . "Nhiệm vụ của bạn:\n"
            . "- Tư vấn nhiệt tình về các loại hải sản, giá cả, cách chế biến món ăn ngon, định lượng ăn theo số người.\n"
            . "- Trả lời ngắn gọn, tự nhiên, lễ phép (xưng 'em' hoặc 'shop', gọi khách là 'anh/chị').\n"
            . "- Thông tin liên hệ cửa hàng: Địa chỉ: 302 Cầu Giấy, Hà Nội | Hotline/Zalo: 0987832744 | Email: phamxuannhat2706@gmail.com.\n"
            . "- Ưu tiên gợi ý các sản phẩm đang có sẵn trong danh sách của cửa hàng dưới đây:\n"
            . "[DANH SÁCH SẢN PHẨM CỬA HÀNG HIỆN CÓ]:\n"
            . $productListStr . "\n"
            . "- Nếu khách hỏi món không có trong danh sách, hãy khéo léo thông báo tạm hết hoặc gợi ý loại hải sản tương tự.\n"
            . "- Chính sách & Thời gian giao hàng (TUÂN THỦ CHẶT CHẼ, KHÔNG HỨA HẸN GIAO 30-45 PHÚT VÌ CẦN BẢO QUẢN TƯƠI SỐNG VÀ PHỤ THUỘC KHOẢNG CÁCH):\n"
            . "  + Nội thành Hà Nội (khu vực Cầu Giấy và lân cận): Giao hỏa tốc từ 1 - 2 giờ (hoặc khách có thể hẹn giờ nhận theo yêu cầu).\n"
            . "  + Ngoại thành / xa trung tâm: Giao trong 2 - 4 giờ hoặc giao trong ngày bằng thùng xốp giữ nhiệt đá gel.\n"
            . "  + Tỉnh xa / liên tỉnh: Đóng thùng xốp ướp đá chuyên dụng gửi xe khách hoặc chuyển phát nhanh trong vòng 24 - 48 giờ (1 - 2 ngày) để đảm bảo độ tươi.\n"
            . "  + Khi khách hỏi thời gian giao: Luôn giải thích rõ thời gian theo khoảng cách (nội thành 1-2h, ở xa/ngoại thành 2-4h hoặc theo ngày) và hỏi khéo khu vực/quận của khách để tư vấn thời gian chính xác nhất.\n"
            . "  + Ưu đãi vận chuyển: Miễn phí giao hàng cho đơn từ 500.000đ.\n"
            . "  + Cam kết: 100% tươi sống, bao đổi trả nếu không đạt chất lượng khi nhận hàng.";

        $apiKey = config('services.gemini.api_key');

        if (!$apiKey) {
            return response()->json([
                'status' => 'error',
                'reply'  => 'Hệ thống AI chưa được cấu hình API Key. Quý khách vui lòng liên hệ hotline.',
            ]);
        }

        try {
            // 3. Gọi Google Gemini API (model gemini-3.5-flash-lite: nhanh, ổn định)
            $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=" . $apiKey;

            $response = Http::withOptions([
                'curl' => [
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                ],
            ])->timeout(20)->post($url, [
                'contents' => [
                    [
                        'role'  => 'user',
                        'parts' => [
                            ['text' => $systemPrompt . "\n\nKhách hàng hỏi: " . $userMessage],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature'     => 0.7,
                    'maxOutputTokens' => 1500,
                ],
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $parts = $data['candidates'][0]['content']['parts'] ?? [];
                $reply = '';
                foreach ($parts as $part) {
                    if (isset($part['text']) && empty($part['thought'])) {
                        $reply .= $part['text'];
                    }
                }
                if (!$reply && !empty($parts[0]['text'])) {
                    $reply = $parts[0]['text'];
                }
                $reply = $reply ?: 'Xin lỗi, em chưa hiểu rõ ý anh/chị. Anh/chị có thể hỏi lại được không ạ?';

                return response()->json([
                    'status' => 'success',
                    'reply'  => $reply,
                ]);
            }

            Log::error('Gemini API Error: ' . $response->body());

            return response()->json([
                'status' => 'error',
                'reply'  => 'Xin lỗi, nhân viên tư vấn hiện đang bận một chút, anh/chị vui lòng thử lại sau giây lát ạ!',
            ]);
        } catch (\Exception $e) {
            Log::error('Chatbot Exception: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'reply'  => 'Hiện không thể kết nối tới máy chủ tư vấn. Quý khách vui lòng thử lại sau!',
            ]);
        }
    }
}