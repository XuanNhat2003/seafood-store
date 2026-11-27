@extends('layouts.admin')

@section('title', 'Danh mục - Seafood Admin')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Quản lý danh mục hải sản</h4>
            <p class="text-muted mb-0" style="font-size:14px">
                <strong class="text-dark">{{ $rootCount }}</strong> danh mục gốc &bull;
                <strong class="text-dark">{{ $childCount }}</strong> danh mục con (nhấn vào danh mục gốc để xem danh mục con)
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if ($childCount > 0)
                <button type="button" id="btnToggleAllCats" class="btn btn-outline-primary px-3" style="border-radius:12px">
                    {{ icon('chevrons-down', 18) }}
                    <span>Mở rộng tất cả</span>
                </button>
            @endif
            <button type="button" id="btnAddCategory"
                    class="btn btn-primary d-flex align-items-center gap-2 px-3 py-2"
                    style="border-radius:12px;background:var(--accent-gradient);border:none">
                {{ icon('plus') }}
                <span>Thêm danh mục</span>
            </button>
        </div>
    </div>

    {{-- Categories Tree Table --}}
    <div class="custom-table-container">
        <div class="table-responsive">
            <table class="table custom-table">
                <thead>
                    <tr>
                        <th class="text-center" style="width:54px">STT</th>
                        <th style="width:56px">Ảnh</th>
                        <th>Tên danh mục</th>
                        <th class="text-center">Cấp</th>
                        <th>Slug</th>
                        <th>Mô tả ngắn</th>
                        <th class="text-center">Thứ tự</th>
                        <th class="text-center">Sản phẩm</th>
                        <th class="text-center">Trạng thái</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categoryTree as $rootIndex => $c)
                        @php
                            $children = $c->children_list ?? collect();
                            $hasChildren = $children->isNotEmpty();
                            $json = ['id' => $c->id, 'name' => $c->name, 'description' => $c->description, 'imageUrl' => $c->image_url,
                                     'parentId' => $c->parent_id, 'sortOrder' => $c->sort_order, 'isActive' => $c->is_active];
                        @endphp
                        <tr class="cat-parent-row" data-cat-id="{{ $c->id }}">
                            <td class="text-center fw-bold text-primary">{{ $rootIndex + 1 }}</td>
                            <td>
                                <img src="{{ img_url($c->image_url, 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=100') }}"
                                     alt="{{ $c->name }}" class="product-img-thumb">
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($hasChildren)
                                        <button type="button" class="cat-toggle-btn" data-toggle-cat="{{ $c->id }}"
                                                aria-expanded="false" title="Xem {{ $children->count() }} danh mục con">
                                            {{ icon('chevron-right', 16) }}
                                        </button>
                                    @else
                                        <span class="cat-toggle-spacer"></span>
                                    @endif
                                    <div class="{{ $hasChildren ? 'cat-name-trigger' : '' }}" @if ($hasChildren) data-toggle-cat="{{ $c->id }}" @endif>
                                        <span class="fw-bold">{{ $c->name }}</span>
                                        @if ($hasChildren)
                                            <span class="cat-child-count">{{ $children->count() }} mục con</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge-parent">Danh mục gốc</span>
                            </td>
                            <td class="text-secondary">{{ $c->slug }}</td>
                            <td class="text-muted small" style="max-width:190px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $c->description }}">{{ $c->description ?: '-' }}</td>
                            <td class="text-center text-muted">{{ $c->sort_order ?? 0 }}</td>
                            <td class="text-center fw-semibold">{{ $c->total_products_count ?? $c->products_count ?? 0 }}</td>
                            <td class="text-center">
                                <span class="badge-status {{ $c->is_active ? 'badge-status-paid' : 'badge-status-cancelled' }}">
                                    {{ $c->is_active ? 'Hoạt động' : 'Ngưng' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary border-0" style="border-radius:8px"
                                            title="Chỉnh sửa" data-edit-category='@json($json)'>
                                        {{ icon('edit-2', 16) }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger border-0" style="border-radius:8px"
                                            title="Ngưng hoạt động" data-delete-category="{{ $c->id }}" {{ $c->is_active ? '' : 'disabled' }}>
                                        {{ icon('trash-2', 16) }}
                                    </button>
                                </div>
                            </td>
                        </tr>

                        @foreach ($children as $childIndex => $ch)
                            @php
                                $chJson = ['id' => $ch->id, 'name' => $ch->name, 'description' => $ch->description, 'imageUrl' => $ch->image_url,
                                           'parentId' => $ch->parent_id, 'sortOrder' => $ch->sort_order, 'isActive' => $ch->is_active];
                            @endphp
                            <tr class="cat-child-row d-none" data-parent-id="{{ $c->id }}">
                                <td class="text-center"></td>
                                <td>
                                    <img src="{{ img_url($ch->image_url, 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=100') }}"
                                         alt="{{ $ch->name }}" class="product-img-thumb">
                                </td>
                                <td class="cat-child-name">{{ $ch->name }}</td>
                                <td class="text-center">
                                    <span class="badge-child">Danh mục con</span>
                                </td>
                                <td class="text-secondary">{{ $ch->slug }}</td>
                                <td class="text-muted small" style="max-width:190px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $ch->description }}">{{ $ch->description ?: '-' }}</td>
                                <td class="text-center text-muted">{{ $ch->sort_order ?? 0 }}</td>
                                <td class="text-center text-muted">{{ $ch->products_count ?? 0 }}</td>
                                <td class="text-center">
                                    <span class="badge-status {{ $ch->is_active ? 'badge-status-paid' : 'badge-status-cancelled' }}">
                                        {{ $ch->is_active ? 'Hoạt động' : 'Ngưng' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary border-0" style="border-radius:8px"
                                                title="Chỉnh sửa" data-edit-category='@json($chJson)'>
                                            {{ icon('edit-2', 16) }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger border-0" style="border-radius:8px"
                                                title="Ngưng hoạt động" data-delete-category="{{ $ch->id }}" {{ $ch->is_active ? '' : 'disabled' }}>
                                            {{ icon('trash-2', 16) }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">Chưa có danh mục nào</td></tr>
                    @endforelse

                    @foreach ($orphans as $oIndex => $ch)
                        @php
                            $chJson = ['id' => $ch->id, 'name' => $ch->name, 'description' => $ch->description, 'imageUrl' => $ch->image_url,
                                       'parentId' => $ch->parent_id, 'sortOrder' => $ch->sort_order, 'isActive' => $ch->is_active];
                        @endphp
                        <tr class="cat-child-row">
                            <td class="text-center"></td>
                            <td>
                                <img src="{{ img_url($ch->image_url, 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?w=100') }}"
                                     alt="{{ $ch->name }}" class="product-img-thumb">
                            </td>
                            <td class="cat-child-name">{{ $ch->name }}</td>
                            <td class="text-center">
                                <span class="badge-child">Danh mục con</span>
                            </td>
                            <td class="text-secondary">{{ $ch->slug }}</td>
                            <td class="text-muted small" style="max-width:190px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $ch->description }}">{{ $ch->description ?: '-' }}</td>
                            <td class="text-center text-muted">{{ $ch->sort_order ?? 0 }}</td>
                            <td class="text-center text-muted">{{ $ch->products_count ?? 0 }}</td>
                            <td class="text-center">
                                <span class="badge-status {{ $ch->is_active ? 'badge-status-paid' : 'badge-status-cancelled' }}">
                                    {{ $ch->is_active ? 'Hoạt động' : 'Ngưng' }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary border-0" style="border-radius:8px"
                                            title="Chỉnh sửa" data-edit-category='@json($chJson)'>
                                        {{ icon('edit-2', 16) }}
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger border-0" style="border-radius:8px"
                                            title="Ngưng hoạt động" data-delete-category="{{ $ch->id }}" {{ $ch->is_active ? '' : 'disabled' }}>
                                        {{ icon('trash-2', 16) }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Add/Edit Modal --}}
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content modal-content-custom">
            <div class="modal-header modal-header-custom">
                <h5 class="modal-title fw-bold" id="categoryModalTitle">Thêm danh mục mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="categoryForm" novalidate>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted" for="cat-name">Tên danh mục <span class="req-star">*</span></label>
                        <input type="text" id="cat-name" class="form-control" maxlength="180" placeholder="Ví dụ: Tôm các loại" required style="border-radius:10px">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted" for="cat-parent">Danh mục cha</label>
                        <select id="cat-parent" class="form-select" style="border-radius:10px">
                            <option value="">— Danh mục gốc —</option>
                            @foreach ($parentOptions as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted" for="cat-sort">Thứ tự hiển thị</label>
                        <input type="number" id="cat-sort" class="form-control" placeholder="0" style="border-radius:10px">
                    </div>

                    <div class="mb-3">
                        <div id="cat-image" data-image-upload data-name="image_url" data-value="" data-label="Hình ảnh danh mục"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-muted" for="cat-desc">Mô tả danh mục</label>
                        <textarea id="cat-desc" class="form-control" rows="3" placeholder="Mô tả ngắn gọn về danh mục..." style="border-radius:10px"></textarea>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch fw-semibold text-muted small">
                            <input class="form-check-input" type="checkbox" id="cat-active-switch" checked>
                            <label class="form-check-label" for="cat-active-switch">Cho phép hiển thị và hoạt động</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer modal-footer-custom">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="border-radius:10px">Hủy</button>
                    <button type="submit" class="btn btn-primary" id="categorySubmit"
                            style="border-radius:10px;background:var(--accent-gradient);border:none">Lưu danh mục</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var BASE_URL = @json(url('/admin/categories'));
    var modalEl = document.getElementById('categoryModal');
    var modal = new bootstrap.Modal(modalEl);
    var form = document.getElementById('categoryForm');
    var titleEl = document.getElementById('categoryModalTitle');
    var nameEl = document.getElementById('cat-name');
    var parentEl = document.getElementById('cat-parent');
    var sortEl = document.getElementById('cat-sort');
    var imageEl = document.getElementById('cat-image');
    var descEl = document.getElementById('cat-desc');
    var activeEl = document.getElementById('cat-active-switch');
    var submitBtn = document.getElementById('categorySubmit');

    var modalType = 'add';
    var current = null;
    var submitting = false;

    // Danh mục gốc làm lựa chọn cha (không thể là cha của chính nó)
    function refreshParentOptions() {
        Array.prototype.forEach.call(parentEl.options, function (opt) {
            if (opt.value === '') return;
            var hide = current && String(current.id) === opt.value;
            opt.hidden = hide;
            opt.disabled = hide;
        });
    }

    function setImage(v) {
        if (typeof imageEl.setValue === 'function') imageEl.setValue(v || '');
        else imageEl.dataset.value = v || '';
    }

    function openModal(type, cat) {
        modalType = type;
        current = cat;
        titleEl.textContent = type === 'add' ? 'Thêm danh mục mới' : 'Chỉnh sửa danh mục';
        nameEl.value = cat ? cat.name : '';
        descEl.value = cat ? (cat.description || '') : '';
        setImage(cat ? (cat.imageUrl || '') : '');
        refreshParentOptions();
        parentEl.value = cat && cat.parentId != null ? String(cat.parentId) : '';
        sortEl.value = cat ? (cat.sortOrder != null ? cat.sortOrder : 0) : 0;
        activeEl.checked = cat ? !!cat.isActive : true;
        modal.show();
    }

    var EXPANDED_KEY = 'admin_cat_expanded';
    var toggleAllBtn = document.getElementById('btnToggleAllCats');

    function getExpandedMap() {
        try {
            var raw = sessionStorage.getItem(EXPANDED_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) { return {}; }
    }

    function saveExpandedMap(map) {
        try { sessionStorage.setItem(EXPANDED_KEY, JSON.stringify(map)); } catch (e) {}
    }

    function setParentExpanded(id, open) {
        var row = document.querySelector('.cat-parent-row[data-cat-id="' + id + '"]');
        var btn = document.querySelector('.cat-toggle-btn[data-toggle-cat="' + id + '"]');
        var children = document.querySelectorAll('.cat-child-row[data-parent-id="' + id + '"]');
        if (!row || !children.length) return;
        row.classList.toggle('is-expanded', open);
        if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        children.forEach(function (ch) { ch.classList.toggle('d-none', !open); });
    }

    function updateToggleAllLabel() {
        if (!toggleAllBtn) return;
        var parents = document.querySelectorAll('.cat-parent-row .cat-toggle-btn');
        var allOpen = parents.length > 0 && Array.prototype.every.call(parents, function (b) {
            return b.getAttribute('aria-expanded') === 'true';
        });
        toggleAllBtn.querySelector('span').textContent = allOpen ? 'Thu gọn tất cả' : 'Mở rộng tất cả';
    }

    (function restoreExpanded() {
        var map = getExpandedMap();
        Object.keys(map).forEach(function (id) {
            if (map[id]) setParentExpanded(id, true);
        });
        updateToggleAllLabel();
    })();

    document.querySelectorAll('[data-toggle-cat]').forEach(function (el) {
        el.addEventListener('click', function () {
            var id = el.dataset.toggleCat;
            var row = document.querySelector('.cat-parent-row[data-cat-id="' + id + '"]');
            var open = !(row && row.classList.contains('is-expanded'));
            setParentExpanded(id, open);
            var map = getExpandedMap();
            if (open) map[id] = true; else delete map[id];
            saveExpandedMap(map);
            updateToggleAllLabel();
        });
    });

    if (toggleAllBtn) {
        toggleAllBtn.addEventListener('click', function () {
            var parents = document.querySelectorAll('.cat-parent-row .cat-toggle-btn');
            var allOpen = Array.prototype.every.call(parents, function (b) {
                return b.getAttribute('aria-expanded') === 'true';
            });
            var open = !allOpen;
            var map = {};
            parents.forEach(function (b) {
                var id = b.dataset.toggleCat;
                setParentExpanded(id, open);
                if (open) map[id] = true;
            });
            saveExpandedMap(map);
            updateToggleAllLabel();
        });
    }

    document.getElementById('btnAddCategory').addEventListener('click', function () { openModal('add', null); });

    document.querySelectorAll('[data-edit-category]').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal('edit', JSON.parse(btn.dataset.editCategory)); });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (submitting) return;
        var name = nameEl.value;
        if (!name) {
            toast.warning('Tên danh mục là bắt buộc!');
            return;
        }

        var payload = {
            name: name,
            description: descEl.value,
            imageUrl: typeof imageEl.getValue === 'function' ? imageEl.getValue() : '',
            parentId: parentEl.value === '' ? null : parseInt(parentEl.value, 10),
            sortOrder: parseInt(sortEl.value, 10) || 0,
            isActive: activeEl.checked
        };

        submitting = true;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang lưu...';

        var req = modalType === 'add'
            ? api(BASE_URL, { method: 'POST', data: payload })
            : api(BASE_URL + '/' + current.id, { method: 'PUT', data: payload });

        req.then(function () {
            if (payload.parentId) {
                var map = getExpandedMap();
                map[String(payload.parentId)] = true;
                saveExpandedMap(map);
            }
            reloadWithToast(modalType === 'add' ? 'Thêm danh mục hải sản thành công!' : 'Cập nhật danh mục thành công!');
        }).catch(function (err) {
            toast.error(err.message || 'Lỗi khi lưu thông tin danh mục!');
            submitting = false;
            submitBtn.disabled = false;
            submitBtn.textContent = 'Lưu danh mục';
        });
    });

    document.querySelectorAll('[data-delete-category]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.dataset.deleteCategory;
            confirmDialog(
                'Bạn có chắc chắn muốn ngưng hoạt động (xóa) danh mục này không? Các sản phẩm thuộc danh mục sẽ bị ảnh hưởng!',
                'Xóa danh mục hải sản',
                'danger'
            ).then(function (ok) {
                if (!ok) return;
                api(BASE_URL + '/' + id, { method: 'DELETE' })
                    .then(function () { reloadWithToast('Đã ngưng hoạt động danh mục thành công!'); })
                    .catch(function (err) {
                        toast.error(err.message || 'Không thể ngưng hoạt động danh mục này (có thể do có ràng buộc khóa ngoại)!');
                    });
            });
        });
    });
})();
</script>
@endpush
