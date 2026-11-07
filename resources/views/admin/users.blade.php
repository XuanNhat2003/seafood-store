@extends('layouts.admin')

@section('title', 'Người dùng & Phân quyền - Seafood Admin')

@section('content')
@php
    $page = $users->currentPage();
    $totalPages = $users->lastPage();
    $totalCount = $users->total();
@endphp
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Quản lý người dùng & Phân quyền vai trò</h4>
            <p class="text-muted small mb-0">Quản lý tài khoản khách hàng, tạo tài khoản nhân viên và phân quyền truy cập hệ thống.</p>
        </div>
        <button type="button" class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2" data-bs-toggle="modal" data-bs-target="#createStaffModal" style="border-radius:10px;background:#0284c7;border:none">
            {{ icon('user-plus', 18) }}
            <span>Thêm nhân viên mới</span>
        </button>
    </div>

    {{-- Role Tabs & Search Bar --}}
    <div class="custom-table-container py-3 mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.users.index', array_merge(request()->except('page', 'role'), ['role' => ''])) }}"
                   class="btn btn-sm {{ empty($role) ? 'btn-primary' : 'btn-outline-secondary' }}" style="border-radius:8px">
                    Tất cả ({{ $counts['all'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge(request()->except('page'), ['role' => 'customer'])) }}"
                   class="btn btn-sm {{ $role === 'customer' ? 'btn-primary' : 'btn-outline-secondary' }}" style="border-radius:8px">
                    Khách hàng ({{ $counts['customer'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge(request()->except('page'), ['role' => 'staff'])) }}"
                   class="btn btn-sm {{ $role === 'staff' ? 'btn-primary' : 'btn-outline-secondary' }}" style="border-radius:8px">
                    Nhân viên cửa hàng ({{ $counts['staff'] ?? 0 }})
                </a>
                <a href="{{ route('admin.users.index', array_merge(request()->except('page'), ['role' => 'admin'])) }}"
                   class="btn btn-sm {{ $role === 'admin' ? 'btn-primary' : 'btn-outline-secondary' }}" style="border-radius:8px">
                    Quản trị viên ({{ $counts['admin'] ?? 0 }})
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3 align-items-center">
            @if ($role)
                <input type="hidden" name="role" value="{{ $role }}">
            @endif
            <div class="col-12 col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0">{{ icon('search') }}</span>
                    <input type="text" name="search" class="form-control bg-light border-0"
                           placeholder="Tìm theo mã KH, họ tên, email, điện thoại..."
                           value="{{ $search }}" style="border-radius:0 8px 8px 0">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-secondary w-100 py-2" style="border-radius:8px">
                    Tìm kiếm
                </button>
            </div>
        </form>
    </div>

    {{-- Users Table --}}
    <div class="custom-table-container">
        <div class="table-responsive">
            <table class="table custom-table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Họ và tên</th>
                        <th>Email</th>
                        <th>Điện thoại</th>
                        <th>Vai trò (Phân quyền)</th>
                        <th>Ngày tạo</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Khóa / Mở</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $u)
                        <tr>
                            <td class="fw-bold text-muted">#{{ $u->id }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-sm rounded-circle d-flex align-items-center justify-content-center fw-bold {{ $u->role === 'admin' ? 'bg-primary text-white' : ($u->role === 'staff' ? 'bg-warning text-dark' : 'bg-light text-secondary') }}" style="width:34px;height:34px;font-size:13px">
                                        {{ mb_strtoupper(mb_substr($u->full_name ?: 'U', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-bold">{{ $u->full_name }}</div>
                                        <small class="text-muted">{{ $u->customer_code }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $u->email }}</td>
                            <td>{{ $u->phone ?: '-' }}</td>
                            <td>
                                @if ($u->id === auth()->id())
                                    <span class="badge bg-primary text-white px-2 py-1" style="font-size:12px">Quản trị viên (Bạn)</span>
                                @else
                                    <select class="form-select form-select-sm role-select border-0 shadow-sm"
                                            style="width:160px;font-weight:600;border-radius:8px;background-color:{{ $u->role === 'admin' ? '#eff6ff' : ($u->role === 'staff' ? '#fef3c7' : '#f8fafc') }};color:{{ $u->role === 'admin' ? '#1d4ed8' : ($u->role === 'staff' ? '#b45309' : '#475569') }}"
                                            data-change-role="{{ $u->id }}" data-original="{{ $u->role }}">
                                        <option value="customer" {{ $u->role === 'customer' ? 'selected' : '' }}>Khách hàng</option>
                                        <option value="staff" {{ $u->role === 'staff' ? 'selected' : '' }}>Nhân viên cửa hàng</option>
                                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Quản trị viên (Admin)</option>
                                    </select>
                                @endif
                            </td>
                            <td>{{ format_date($u->created_at) }}</td>
                            <td>
                                <span class="badge-status {{ $u->is_active ? 'badge-status-paid' : 'badge-status-cancelled' }}">
                                    {{ $u->is_active ? 'Hoạt động' : 'Đang khóa' }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if ($u->id === auth()->id())
                                    <span class="text-muted small">Mặc định</span>
                                @else
                                    <button type="button"
                                            class="btn btn-sm {{ $u->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} border-0"
                                            style="border-radius:8px"
                                            title="{{ $u->is_active ? 'Khóa tài khoản' : 'Mở khóa tài khoản' }}"
                                            data-toggle-user="{{ $u->id }}" data-active="{{ $u->is_active ? '1' : '0' }}">
                                        {{ $u->is_active ? icon('lock', 16) : icon('unlock', 16) }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Không tìm thấy người dùng nào</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($totalPages > 1)
            <div class="d-flex justify-content-between align-items-center mt-4">
                <span class="text-muted small">
                    Hiển thị {{ ($page - 1) * $pageSize + 1 }} - {{ min($page * $pageSize, $totalCount) }} trên {{ $totalCount }} người dùng
                </span>
                <nav>
                    <ul class="pagination mb-0 gap-1">
                        <li class="page-item {{ $page === 1 ? 'disabled' : '' }}">
                            <a class="page-link border-0" href="{{ $users->url(max(1, $page - 1)) }}" style="border-radius:8px">Trước</a>
                        </li>
                        @for ($i = 1; $i <= $totalPages; $i++)
                            <li class="page-item {{ $page === $i ? 'active' : '' }}">
                                <a class="page-link border-0" href="{{ $users->url($i) }}" style="border-radius:8px">{{ $i }}</a>
                            </li>
                        @endfor
                        <li class="page-item {{ $page === $totalPages ? 'disabled' : '' }}">
                            <a class="page-link border-0" href="{{ $users->url(min($totalPages, $page + 1)) }}" style="border-radius:8px">Sau</a>
                        </li>
                    </ul>
                </nav>
            </div>
        @endif
    </div>
</div>

{{-- Modal Thêm Nhân viên Mới --}}
<div class="modal fade" id="createStaffModal" tabindex="-1" aria-labelledby="createStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius:16px;overflow:hidden">
            <div class="modal-header border-0 bg-light p-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2 rounded-3" style="background:#e0f2fe;color:#0284c7">
                        {{ icon('user-plus', 24) }}
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-1" id="createStaffModalLabel">Thêm nhân viên mới</h5>
                        <p class="text-muted small mb-0">Tài khoản này sẽ có quyền truy cập 8 chức năng vận hành cửa hàng.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="{{ route('admin.users.staff.store') }}" class="p-4">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" class="form-control" required placeholder="Ví dụ: Nguyễn Văn Nhân Viên" style="border-radius:8px">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email đăng nhập <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" required placeholder="nhanvien@seafood.com" style="border-radius:8px">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" placeholder="0901234567" style="border-radius:8px">
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Mật khẩu khởi tạo <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự" style="border-radius:8px">
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light px-4 py-2" data-bs-dismiss="modal" style="border-radius:8px">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 py-2" style="border-radius:8px;background:#0284c7;border:none">Tạo tài khoản</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var USERS_URL = @json(url('/admin/users')) + '/';
    var updatingId = null;

    // 1. Phân quyền vai trò người dùng (Quản lý vai trò)
    document.querySelectorAll('[data-change-role]').forEach(function (select) {
        select.addEventListener('change', function () {
            var id = select.dataset.changeRole;
            var newRole = select.value;
            var original = select.dataset.original;

            var roleLabels = {
                'customer': 'Khách hàng',
                'staff': 'Nhân viên cửa hàng',
                'admin': 'Quản trị viên (Admin)'
            };

            confirmDialog(
                'Bạn có chắc chắn muốn chuyển vai trò tài khoản này thành "' + roleLabels[newRole] + '"?',
                'Xác nhận phân quyền',
                'info'
            ).then(function (ok) {
                if (!ok) {
                    select.value = original;
                    return;
                }

                select.disabled = true;
                api(USERS_URL + id + '/role', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ role: newRole })
                }).then(function (res) {
                    select.dataset.original = newRole;
                    select.disabled = false;
                    reloadWithToast(res.message || 'Cập nhật vai trò thành công!');
                }).catch(function (err) {
                    select.value = original;
                    select.disabled = false;
                    toast.error(err.message || 'Không thể cập nhật vai trò!');
                });
            });
        });
    });

    // 2. Khóa / Mở khóa tài khoản
    document.querySelectorAll('[data-toggle-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (updatingId !== null) return;
            var id = btn.dataset.toggleUser;
            var currentStatus = btn.dataset.active === '1';
            var actionText = currentStatus ? 'khóa' : 'mở khóa';

            confirmDialog(
                'Bạn có chắc chắn muốn ' + actionText + ' tài khoản người dùng này?',
                currentStatus ? 'Khóa tài khoản' : 'Mở khóa tài khoản',
                currentStatus ? 'danger' : 'info'
            ).then(function (ok) {
                if (!ok || updatingId !== null) return;
                updatingId = id;
                var original = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';

                api(USERS_URL + id + '/status', { method: 'PUT' })
                    .then(function () { reloadWithToast('Đã ' + actionText + ' tài khoản thành công!'); })
                    .catch(function (err) {
                        toast.error(err.message || 'Không thể thực hiện hành động này!');
                        btn.disabled = false;
                        btn.innerHTML = original;
                        updatingId = null;
                    });
            });
        });
    });
})();
</script>
@endpush
