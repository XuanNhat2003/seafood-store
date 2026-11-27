@extends('layouts.shop')

@section('title', 'Thanh toán - Hải Sản Tươi Ngon')

@section('content')
<h2 class="shop-page-title mb-4">Thanh toán</h2>

@if (empty($cart['items']))
    <div class="shop-panel text-center">
        <p class="mb-3">Giỏ hàng của bạn đang trống, không thể thanh toán.</p>
        <a href="{{ url('/san-pham') }}" class="btn-shop-orange">Tiếp tục mua sắm</a>
    </div>
@else
    @php $pm = old('payment_method', 'cod'); @endphp
    <form method="POST" action="{{ route('checkout.store') }}" id="checkoutForm">
        @csrf
        <input type="hidden" name="voucher_code" id="voucherCodeField" value="">
        <div class="row g-4">
            {{-- LEFT: shipping info --}}
            <div class="col-lg-7">
                <div class="shop-panel">
                    <h5 class="fw-bold mb-3">Thông tin giao hàng</h5>

                    <div class="mb-3">
                        <label class="shop-form-label">Họ tên <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="shop-input" value="{{ old('full_name', $user->full_name) }}" placeholder="Nhập họ tên người nhận">
                    </div>
                    <div class="mb-3">
                        <label class="shop-form-label">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="shop-input" value="{{ old('phone', $user->phone) }}" placeholder="Nhập số điện thoại">
                    </div>
                    <div class="mb-3">
                        <label class="shop-form-label">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                        <textarea name="shipping_address" class="shop-input" rows="3" placeholder="Nhập địa chỉ nhận hàng">{{ old('shipping_address', $user->address) }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="shop-form-label">Ghi chú</label>
                        <textarea name="note" class="shop-input" rows="2" placeholder="Ghi chú cho đơn hàng (tùy chọn)">{{ old('note') }}</textarea>
                    </div>

                    <div class="mb-1">
                        <label class="shop-form-label">Phương thức thanh toán</label>
                        <label class="pm-option {{ $pm === 'cod' ? 'active' : '' }}" for="pm-cod">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm-cod" value="cod" {{ $pm === 'cod' ? 'checked' : '' }}>
                            <span>Thanh toán khi nhận hàng (COD)</span>
                            <span class="ms-auto text-muted">{{ icon('truck', 18) }}</span>
                        </label>
                        <!-- <label class="pm-option {{ $pm === 'bank' ? 'active' : '' }}" for="pm-bank">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm-bank" value="bank" {{ $pm === 'bank' ? 'checked' : '' }}>
                            <span>Chuyển khoản ngân hàng</span>
                            <span class="ms-auto text-muted">{{ icon('credit-card', 18) }}</span>
                        </label> -->
                        <label class="pm-option {{ $pm === 'vnpay' ? 'active' : '' }} {{ $vnpayAvailable ? '' : 'opacity-50' }}" for="pm-vnpay">
                            <input class="form-check-input" type="radio" name="payment_method" id="pm-vnpay" value="vnpay" {{ $pm === 'vnpay' ? 'checked' : '' }} {{ $vnpayAvailable ? '' : 'disabled' }}>
                            <span>Chuyển khoản ngân hàng <small class="text-muted d-block" style="font-size:12px">Thẻ nội địa và tài khoản ngân hàng (môi trường sandbox)</small></span>
                            <span class="badge-vnpay ms-auto">VN<span style="color:#e31d1c">PAY</span></span>
                        </label>
                    </div>
                </div>

                <div class="mt-3">
                    <a href="{{ url('/gio-hang') }}" class="text-decoration-none">{{ icon('arrow-left', null, 'me-1') }} Quay lại giỏ hàng</a>
                </div>
            </div>

            {{-- RIGHT: order summary --}}
            <div class="col-lg-5">
                <div class="shop-panel">
                    <h5 class="fw-bold mb-3">Đơn hàng của bạn</h5>

                    @foreach ($cart['items'] as $item)
                        <div class="d-flex justify-content-between align-items-center mb-2 small">
                            <span class="text-truncate me-2">{{ $item['productName'] }} <span class="text-muted">x {{ $item['quantity'] }}</span></span>
                            <span class="fw-semibold text-nowrap">{{ format_price($item['subtotal']) }}</span>
                        </div>
                    @endforeach

                    <hr>

                    {{-- Voucher box --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="shop-form-label mb-0">Mã giảm giá</label>
                            <a href="{{ route('promotions') }}" class="small text-decoration-none">Xem ưu đãi &amp; cách dùng</a>
                        </div>
                        <div class="d-flex gap-2">
                            @php
                                $prefillVoucher = is_string(old('voucher_code'))
                                    ? old('voucher_code')
                                    : (is_string(request('voucher')) ? request('voucher') : '');
                            @endphp
                            <input type="text" class="shop-input" placeholder="Nhập mã giảm giá" id="voucherInput" value="{{ $prefillVoucher }}">
                            <button type="button" class="btn-shop-blue text-nowrap" id="btnApplyVoucher">{{ icon('tag', null, 'me-1') }} Áp dụng</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2 small d-none" id="voucherApplied">
                            <span class="text-success">Đã áp dụng mã <strong id="voucherAppliedCode"></strong></span>
                            <button type="button" class="btn btn-link text-danger p-0 text-decoration-none small" id="btnRemoveVoucher">Xóa mã</button>
                        </div>

                        @if ($vouchers->isNotEmpty())
                            <div class="mt-3">
                                <div class="small text-muted fw-semibold mb-2">Mã hiện có ({{ $vouchers->count() }})</div>
                                <div class="voucher-picker-list" id="voucherPickerList">
                                    @foreach ($vouchers as $v)
                                        @php
                                            $eligible = (float) $cart['totalAmount'] >= (float) $v->min_order_amount;
                                            $missing = max(0, (float) $v->min_order_amount - (float) $cart['totalAmount']);
                                        @endphp
                                        <div class="voucher-picker-item {{ $eligible ? '' : 'disabled' }}" data-voucher-item="{{ $v->code }}">
                                            <div style="min-width:0">
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <span class="voucher-code-pill" style="font-size:12.5px;padding:1px 7px">{{ $v->code }}</span>
                                                    <span class="fw-bold text-danger small">{{ $v->discount_label }}</span>
                                                </div>
                                                <div class="text-muted mt-1" style="font-size:12px">
                                                    {{ $v->condition_label }} · HSD: {{ $v->expiry_date->format('d/m/Y') }}
                                                </div>
                                                @if (! $eligible)
                                                    <div class="text-danger mt-1" style="font-size:11.5px">
                                                        Mua thêm {{ format_price($missing) }} để dùng mã này
                                                    </div>
                                                @endif
                                            </div>
                                            @if ($eligible)
                                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap fw-semibold" data-pick-voucher="{{ $v->code }}">
                                                    Chọn
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled>
                                                    Chưa đủ ĐK
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <hr>

                    <div class="summary-row"><span>Tạm tính</span><span>{{ format_price($cart['totalAmount']) }}</span></div>
                    <div class="summary-row text-success d-none" id="discountRow"><span>Giảm giá</span><span id="discountValue"></span></div>
                    <div class="summary-total"><span>Tổng thanh toán</span><span id="grandTotal">{{ format_price($cart['totalAmount']) }}</span></div>

                    <button type="submit" class="btn-shop-orange w-100 mt-3" id="btnSubmitOrder" data-loading-text="Đang xử lý...">ĐẶT HÀNG</button>
                </div>
            </div>
        </div>
    </form>
@endif
@endsection

@push('scripts')
@if (!empty($cart['items']))
<script>
(function () {
    var totalAmount = {{ (float) $cart['totalAmount'] }};
    var VOUCHER_URL = @json(route('checkout.voucher'));
    var form = document.getElementById('checkoutForm');
    var input = document.getElementById('voucherInput');
    var applyBtn = document.getElementById('btnApplyVoucher');
    var codeField = document.getElementById('voucherCodeField');
    var submitBtn = document.getElementById('btnSubmitOrder');

    function setVoucher(v) {
        var applied = !!v;
        var appliedCode = applied ? String(v.code || '').toUpperCase() : '';
        codeField.value = applied ? v.code : '';
        input.disabled = applied;
        applyBtn.disabled = applied;
        if (applied) input.value = v.code;
        document.getElementById('voucherApplied').classList.toggle('d-none', !applied);
        document.getElementById('discountRow').classList.toggle('d-none', !applied);
        if (applied) {
            document.getElementById('voucherAppliedCode').textContent = v.code;
            document.getElementById('discountValue').textContent = '▼ -' + formatPrice(v.discountValue);
        }
        document.getElementById('grandTotal').textContent = formatPrice(applied ? v.finalAmount : totalAmount);

        document.querySelectorAll('[data-voucher-item]').forEach(function (item) {
            var isThis = applied && item.getAttribute('data-voucher-item').toUpperCase() === appliedCode;
            item.classList.toggle('active', isThis);
            var pickBtn = item.querySelector('[data-pick-voucher]');
            if (pickBtn) {
                pickBtn.disabled = isThis;
                pickBtn.textContent = isThis ? 'Đang dùng' : 'Chọn';
                pickBtn.classList.toggle('btn-success', isThis);
                pickBtn.classList.toggle('btn-outline-primary', !isThis);
            }
        });
    }

    function applyVoucher(code, silent) {
        code = String(code || '').trim();
        if (!code) {
            if (!silent) toast.warning('Vui lòng nhập mã giảm giá.');
            return;
        }
        applyBtn.disabled = true;
        api(VOUCHER_URL, { method: 'POST', data: { code: code, orderAmount: totalAmount } })
            .then(function (res) {
                if (res && res.success && res.data && res.data.valid) {
                    setVoucher(res.data);
                    if (!silent) toast.success(res.message || 'Áp dụng mã giảm giá thành công.');
                } else {
                    setVoucher(null);
                    toast.error((res && res.message) || 'Mã giảm giá không hợp lệ.');
                }
            })
            .catch(function (err) { setVoucher(null); toast.error(err.message || 'Không thể áp dụng mã giảm giá.'); })
            .finally(function () { if (!codeField.value) applyBtn.disabled = false; });
    }

    applyBtn.addEventListener('click', function () {
        applyVoucher(input.value);
    });

    var pickerList = document.getElementById('voucherPickerList');
    if (pickerList) {
        pickerList.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-pick-voucher]');
            if (!btn || btn.disabled) return;
            var code = btn.getAttribute('data-pick-voucher');
            input.value = code;
            applyVoucher(code);
        });
    }

    document.getElementById('btnRemoveVoucher').addEventListener('click', function () {
        setVoucher(null);
        input.value = '';
    });

    if (input.value.trim()) {
        applyVoucher(input.value, false);
    }

    // Highlight phương thức thanh toán + đổi nhãn nút
    function syncPm() {
        document.querySelectorAll('.pm-option').forEach(function (l) {
            l.classList.toggle('active', l.querySelector('input').checked);
        });
        var vn = document.getElementById('pm-vnpay').checked;
        submitBtn.textContent = vn ? 'ĐẶT HÀNG & THANH TOÁN VNPAY' : 'ĐẶT HÀNG';
    }
    document.querySelectorAll('input[name="payment_method"]').forEach(function (r) { r.addEventListener('change', syncPm); });
    syncPm();

    form.addEventListener('submit', function (e) {
        if (!form.full_name.value.trim() || !form.phone.value.trim() || !form.shipping_address.value.trim()) {
            e.preventDefault();
            toast.warning('Vui lòng điền đầy đủ thông tin giao hàng.');
        }
    });
})();
</script>
@endif
@endpush
