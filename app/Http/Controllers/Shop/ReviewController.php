<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** POST /danh-gia — đánh giá cả đơn hàng hoặc từng sản phẩm */
    public function store(Request $request)
    {
        // Lưu hoặc cập nhật đánh giá của khách hàng (hỗ trợ cả form thường và AJAX)
        $user = $request->user();
        $rating = (int) $request->input('rating');
        $comment = is_string($request->input('comment')) ? trim($request->input('comment')) : '';
        $isAjax = $request->ajax() || $request->wantsJson();

        // 1. Trường hợp đánh giá cả đơn hàng
        if ($request->filled('order_id')) {
            $order = Order::with('items')->where('id', $request->input('order_id'))
                ->where('user_id', $user->id)
                ->first();

            if (!$order) {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn hàng.'], 404);
                }
                return back()->with('error', 'Không tìm thấy đơn hàng.');
            }

            if ($order->status !== 'delivered') {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'Chỉ có thể đánh giá đơn hàng đã giao thành công.'], 403);
                }
                return back()->with('error', 'Chỉ có thể đánh giá đơn hàng đã giao thành công.');
            }

            if ($rating < 1 || $rating > 5) {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'Đánh giá phải từ 1 đến 5 sao.'], 422);
                }
                return back()->with('error', 'Đánh giá phải từ 1 đến 5 sao.');
            }
            if ($comment === '') {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'Vui lòng nhập nội dung đánh giá.'], 422);
                }
                return back()->with('info', 'Vui lòng nhập nội dung đánh giá.');
            }

            $productIds = $order->items->pluck('product_id')->filter()->unique();
            if ($productIds->isEmpty()) {
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'Đơn hàng không có sản phẩm nào hợp lệ.'], 422);
                }
                return back()->with('error', 'Đơn hàng không có sản phẩm nào hợp lệ.');
            }

            foreach ($productIds as $pid) {
                $review = Review::where('product_id', $pid)->where('user_id', $user->id)->first();
                if ($review) {
                    $review->update([
                        'user_name' => $user->full_name ?: 'Khách hàng',
                        'rating' => $rating,
                        'comment' => $comment,
                        'is_approved' => true,
                    ]);
                } else {
                    Review::create([
                        'product_id' => $pid,
                        'user_id' => $user->id,
                        'user_name' => $user->full_name ?: 'Khách hàng',
                        'rating' => $rating,
                        'comment' => $comment,
                        'is_approved' => true,
                    ]);
                }
            }

            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'message' => 'Cảm ơn bạn đã đánh giá đơn hàng!',
                    'order_id' => $order->id,
                    'rating' => $rating,
                    'comment' => $comment,
                ]);
            }

            return back()->with('success', 'Cảm ơn bạn đã đánh giá đơn hàng!');
        }

        // 2. Trường hợp đánh giá theo từng sản phẩm đơn lẻ (tại trang chi tiết sản phẩm)
        $product = Product::where('id', $request->input('product_id'))->where('is_active', true)->first();
        if (!$product) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Sản phẩm không tồn tại.'], 404);
            }
            return back()->with('error', 'Sản phẩm không tồn tại.');
        }

        if (!$user->hasPurchased($product->id)) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Bạn chỉ có thể đánh giá sản phẩm đã mua và nhận hàng.'], 403);
            }
            return back()->with('error', 'Bạn chỉ có thể đánh giá sản phẩm đã mua và nhận hàng.');
        }
        if ($rating < 1 || $rating > 5) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Đánh giá phải từ 1 đến 5 sao.'], 422);
            }
            return back()->with('error', 'Đánh giá phải từ 1 đến 5 sao.');
        }
        if ($comment === '') {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Vui lòng nhập nội dung đánh giá.'], 422);
            }
            return back()->with('info', 'Vui lòng nhập nội dung đánh giá.');
        }

        $review = Review::where('product_id', $product->id)->where('user_id', $user->id)->first();
        if ($review) {
            $review->update([
                'user_name' => $user->full_name ?: 'Khách hàng',
                'rating' => $rating,
                'comment' => $comment,
                'is_approved' => true,
            ]);
        } else {
            $review = Review::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'user_name' => $user->full_name ?: 'Khách hàng',
                'rating' => $rating,
                'comment' => $comment,
                'is_approved' => true,
            ]);
        }

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã đánh giá sản phẩm!',
                'review' => [
                    'id' => $review->id,
                    'product_id' => $product->id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                ],
            ]);
        }

        return back()->with('success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
    }
}
