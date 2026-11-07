<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Khu vực khách hàng: yêu cầu đăng nhập bằng tài khoản KHÁCH HÀNG.
 * Admin và cửa hàng dùng chung phiên đăng nhập, nên phiên admin ở cửa hàng
 * được coi như chưa đăng nhập (không mua hàng, không đánh giá thay khách).
 */
class CustomerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user || in_array($user->role, ['admin', 'staff'], true)) {
            $msg = 'Vui lòng đăng nhập để tiếp tục.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg, 'redirect' => route('login')], 401);
            }
            return redirect()->guest(route('login'))->with('info', $msg);
        }
        return $next($request);
    }
}
