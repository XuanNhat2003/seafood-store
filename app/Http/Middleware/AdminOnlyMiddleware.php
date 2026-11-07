<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Chỉ cho phép người dùng có role = 'admin' truy cập.
 * Nhân viên (role = 'staff') sẽ bị chặn và thông báo không đủ quyền.
 */
class AdminOnlyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'admin') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Chức năng này chỉ dành riêng cho Quản trị viên (Admin).'], 403);
            }
            return redirect()->route('admin.dashboard')->with('error', 'Bạn không có quyền truy cập chức năng này. Chức năng chỉ dành riêng cho Quản trị viên (Admin)!');
        }
        return $next($request);
    }
}

