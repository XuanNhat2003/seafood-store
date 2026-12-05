<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    const PAGE_SIZE = 10;

    /**
     * GET /admin/users — Danh sách người dùng, nhân viên & phân quyền vai trò
     */
    public function index(Request $request)
    {
        // Hiển thị danh sách người dùng, lọc theo vai trò và từ khóa tìm kiếm
        $search = is_string($request->query('search')) ? $request->query('search') : '';
        $role = is_string($request->query('role')) ? trim($request->query('role')) : '';

        $query = User::query();

        if ($role !== '' && in_array($role, ['customer', 'staff', 'admin'], true)) {
            $query->where('role', $role);
        }

        $keyword = mb_strtolower(trim($search));
        if ($keyword !== '') {
            $numericKeyword = Str::startsWith($keyword, 'kh') ? substr($keyword, 2) : $keyword;
            $hasUserId = preg_match('/^\s*[+-]?\d{1,9}\s*$/', $numericKeyword) === 1;
            $userId = $hasUserId ? (int) trim($numericKeyword) : null;
            $like = '%' . addcslashes($keyword, '\\%_') . '%';

            $query->where(function ($q) use ($like, $hasUserId, $userId) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhere(function ($q2) use ($like) {
                        $q2->whereNotNull('phone')->where('phone', 'like', $like);
                    });
                if ($hasUserId) {
                    $q->orWhere('id', $userId);
                }
            });
        }

        $users = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        if ($users->total() > 0 && $users->currentPage() > $users->lastPage()) {
            return redirect($users->url($users->lastPage()));
        }

        $pageSize = self::PAGE_SIZE;

        // Thống kê nhanh theo vai trò
        $counts = [
            'all' => User::count(),
            'customer' => User::where('role', 'customer')->count(),
            'staff' => User::where('role', 'staff')->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];

        return view('admin.users', compact('users', 'search', 'role', 'pageSize', 'counts'));
    }

    /**
     * POST /admin/users/staff — Tạo tài khoản nhân viên mới (Quản lý nhân viên)
     */
    public function storeStaff(Request $request)
    {
        // Tạo tài khoản nhân viên mới
        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:6',
        ], [
            'full_name.required' => 'Vui lòng nhập họ và tên nhân viên.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email không hợp lệ.',
            'email.unique' => 'Email này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.min' => 'Mật khẩu phải từ 6 ký tự trở lên.',
        ]);

        $user = User::create([
            'full_name' => trim($request->full_name),
            'email' => strtolower(trim($request->email)),
            'phone' => $request->phone ? trim($request->phone) : null,
            'password' => Hash::make($request->password),
            'role' => 'staff',
            'is_active' => true,
        ]);

        return redirect()->route('admin.users.index', ['role' => 'staff'])
            ->with('success', "Đã tạo tài khoản nhân viên '{$user->full_name}' thành công!");
    }

    /**
     * PUT /admin/users/{id}/role — Phân quyền vai trò người dùng (Quản lý vai trò)
     */
    public function updateRole(Request $request, $id)
    {
        // Cập nhật vai trò người dùng
        $request->validate([
            'role' => 'required|in:customer,staff,admin',
        ]);

        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Không tìm thấy người dùng.'], 404);
        }

        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'Bạn không thể tự thay đổi vai trò của chính mình.'], 400);
        }

        $oldRole = $user->role;
        $user->role = $request->role;
        $user->save();

        $roleNames = [
            'customer' => 'Khách hàng',
            'staff' => 'Nhân viên cửa hàng',
            'admin' => 'Quản trị viên (Admin)',
        ];

        return response()->json([
            'message' => "Đã cập nhật vai trò của '{$user->full_name}' thành {$roleNames[$user->role]}!",
            'id' => $user->id,
            'role' => $user->role,
            'roleName' => $roleNames[$user->role],
        ]);
    }

    /**
     * PUT /admin/users/{id}/status — Khóa / Mở khóa tài khoản
     */
    public function toggleStatus($id)
    {
        // Khóa hoặc mở khóa tài khoản
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Không tìm thấy người dùng.'], 404);
        }

        // Không cho phép tự khóa tài khoản của chính mình
        if ($user->id === Auth::id()) {
            return response()->json(['message' => 'Bạn không thể tự khóa tài khoản của chính mình.'], 400);
        }

        // Không cho khóa tài khoản Admin tối cao khác qua API trừ khi có xác nhận
        if ($user->role === 'admin' && User::where('role', 'admin')->where('is_active', true)->count() <= 1 && $user->is_active) {
            return response()->json(['message' => 'Không thể khóa tài khoản Quản trị viên duy nhất còn lại.'], 400);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        return response()->json([
            'message' => $user->is_active ? 'Đã mở khóa tài khoản thành công!' : 'Đã khóa tài khoản thành công!',
            'id' => $user->id,
            'email' => $user->email,
            'fullName' => $user->full_name,
            'phone' => $user->phone,
            'address' => $user->address,
            'role' => $user->role,
            'isActive' => (bool) $user->is_active,
            'createdAt' => format_date($user->created_at),
        ]);
    }
}
