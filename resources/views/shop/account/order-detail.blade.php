@extends('shop.account.layout')

@section('title', 'Chi tiết đơn hàng - Hải Sản Tươi Ngon')

@section('account')
@if (!$order)
    <div class="shop-panel">
        <div class="shop-empty text-center py-5">
            {{ icon('x-circle', 56, 'mb-3 text-muted') }}
            <p class="mb-3">Không tìm thấy đơn hàng</p>
            <a href="{{ route('account.orders') }}" class="btn-shop-orange">Về danh sách đơn hàng</a>
        </div>
    </div>
@else
@php
    $STATUS_FLOW = ['pending', 'confirmed', 'shipping', 'delivered'];
    $STEPS = [
        ['key' => 'pending', 'label' => 'Chờ xác nhận', 'icon' => 'clock'],
        ['key' => 'confirmed', 'label' => 'Đã xác nhận', 'icon' => 'check-circle'],
        ['key' => 'shipping', 'label' => 'Đang giao', 'icon' => 'truck'],
        ['key' => 'delivered', 'label' => 'Đã giao', 'icon' => 'package'],
    ];
    $isCancelled = $order->status === 'cancelled';
    $currentIndex = array_search($order->status, $STATUS_FLOW, true);
    $currentIndex = $currentIndex === false ? -1 : $currentIndex;
    $fillPercent = $currentIndex > 0 ? ($currentIndex / 3) * 100 : 0;
    $pmLabel = $order->payment_method === 'cod' ? 'Thanh toán khi nhận hàng'
        : ($order->payment_method === 'bank' ? 'Chuyển khoản' : ($order->payment_method === 'vnpay' ? 'VNPay' : ($order->payment_method ?: '-')));
@endphp
<div class="order-detail">
    <a href="{{ route('account.orders') }}" class="shop-link-action mb-3 d-inline-flex">{{ icon('arrow-left') }} Quay lại danh sách đơn hàng</a>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h5 mb-1">Đơn hàng {{ $order->order_code ?: '#' . $order->id }}</h1>
            <div class="text-muted" style="font-size:13px">Đặt lúc {{ format_date($order->created_at) }}</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if ($order->status === 'delivered')
                @php
                    $firstReview = $order->items->map(fn($it) => $userReviews->get($it->product_id))->filter()->first();
                @endphp
                @if ($firstReview)
                    <button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" id="btnOpenOrderReview"
                            style="font-size:13px;padding:6px 14px;border-radius:6px;font-weight:600"
                            data-rating="{{ $firstReview->rating }}"
                            data-comment="{{ $firstReview->comment }}">
                        {{ icon('check-circle', 14) }} Đã đánh giá ({{ $firstReview->rating }}★)
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-shop-orange d-inline-flex align-items-center gap-1" id="btnOpenOrderReview"
                            style="font-size:13px;padding:6px 14px;border-radius:6px;font-weight:600"
                            data-rating="5"
                            data-comment="">
                        {{ icon('star', 14, '', '#fff') }} Đánh giá đơn hàng
                    </button>
                @endif
            @endif
            <span class="order-status-badge osb-{{ $order->status }}">{{ status_label($order->status) }}</span>
        </div>
    </div>

    @if ($isCancelled)
        <div class="order-cancelled-note">{{ icon('x-circle') }} Đơn hàng đã bị hủy</div>
    @endif

    {{-- Thông báo thanh toán VNPay --}}
    @if ($order->can_pay_vnpay)
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 p-3" style="background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;color:#9a3412">
            <div class="d-flex align-items-center gap-2 fw-semibold">{{ icon('alert-circle') }} Đơn hàng chưa được thanh toán qua VNPay.</div>
            <form method="POST" action="{{ route('account.orders.vnpay', $order->id) }}" class="m-0">
                @csrf
                <button type="submit" class="btn-shop-blue" style="padding:8px 18px" data-loading-text="Đang chuyển tới VNPay...">{{ icon('credit-card') }} Thanh toán ngay qua VNPay</button>
            </form>
        </div>
    @elseif ($order->payment_method === 'vnpay' && $order->payment_status === 'paid')
        <div class="d-flex align-items-center gap-2 mb-3 p-3" style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;color:#047857;font-weight:600">
            {{ icon('check-circle') }} Đã thanh toán qua VNPay
            @if ($order->vnpay_transaction_no) — Mã GD: {{ $order->vnpay_transaction_no }} @endif
            @if ($order->paid_at) ({{ format_date($order->paid_at) }}) @endif
        </div>
    @endif

    {{-- Timeline --}}
    <div class="order-timeline{{ $isCancelled ? ' cancelled' : '' }}">
        <div class="ot-line"><div class="ot-line-fill" style="width:{{ $fillPercent }}%"></div></div>
        @foreach ($STEPS as $idx => $step)
            @php
                $done = !$isCancelled && $currentIndex >= $idx;
                $current = !$isCancelled && $currentIndex === $idx;
            @endphp
            <div class="ot-step{{ $done ? ' done' : '' }}{{ $current ? ' current' : '' }}">
                <div class="ot-ico">{{ icon($step['icon']) }}</div>
                <div class="ot-label">{{ $step['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Recipient info --}}
    <div class="shop-panel mt-4">
        <h2 class="shop-panel-title h6 mb-3">Thông tin nhận hàng</h2>
        <div class="order-info-grid">
            <div class="order-info-row"><span class="oi-label">Người nhận</span><span class="oi-value">{{ $order->full_name ?: '-' }}</span></div>
            <div class="order-info-row"><span class="oi-label">SĐT</span><span class="oi-value">{{ $order->phone ?: '-' }}</span></div>
            <div class="order-info-row"><span class="oi-label">Địa chỉ</span><span class="oi-value">{{ $order->shipping_address ?: '-' }}</span></div>
            <div class="order-info-row"><span class="oi-label">Ghi chú</span><span class="oi-value">{{ $order->note ?: '-' }}</span></div>
            <div class="order-info-row"><span class="oi-label">Phương thức thanh toán</span><span class="oi-value">{{ $pmLabel }}</span></div>
            <div class="order-info-row"><span class="oi-label">Tình trạng TT</span><span class="oi-value">{{ payment_status_label($order->payment_status) }}</span></div>
        </div>
    </div>

    {{-- Items --}}
    <div class="shop-panel mt-4">
        <h2 class="shop-panel-title h6 mb-3">Sản phẩm</h2>
        <div class="order-items">
            @foreach ($order->items as $it)
                <div class="order-item">
                    <img class="order-item-img" src="{{ img_url($it->display_image, asset('images/logo.png')) }}" alt="{{ $it->product_name }}">
                    <div class="order-item-info">
                        <div class="order-item-name">{{ $it->product_name }}</div>
                        <div class="order-item-qty text-muted">x{{ $it->quantity }} {{ $it->unit }}</div>
                        @if ($order->status === 'delivered' && $it->product_id)
                            @php $rv = $userReviews->get($it->product_id); @endphp
                            <div class="mt-2 d-flex align-items-center gap-2 flex-wrap" id="review-action-wrap-{{ $it->product_id }}">
                                @if ($rv)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size:12px">
                                        {{ icon('check-circle', 13) }} Đã đánh giá ({{ $rv->rating }}★)
                                    </span>
                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 btn-open-single-review"
                                            style="font-size:12.5px;color:#0e63b0;font-weight:600"
                                            data-pid="{{ $it->product_id }}"
                                            data-name="{{ $it->product_name }}"
                                            data-img="{{ img_url($it->display_image, asset('images/logo.png')) }}"
                                            data-rating="{{ $rv->rating }}"
                                            data-comment="{{ $rv->comment }}">
                                        (Sửa đánh giá)
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-shop-orange btn-open-single-review"
                                            style="font-size:12px;padding:3px 12px;border-radius:6px;display:inline-flex;align-items:center;gap:4px"
                                            data-pid="{{ $it->product_id }}"
                                            data-name="{{ $it->product_name }}"
                                            data-img="{{ img_url($it->display_image, asset('images/logo.png')) }}"
                                            data-rating="5"
                                            data-comment="">
                                        {{ icon('star', 13, '', '#fff') }} Đánh giá sản phẩm
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="order-item-prices text-end">
                        <div class="order-item-price text-muted">{{ format_price($it->price) }}</div>
                        <div class="order-item-subtotal fw-semibold">{{ format_price($it->subtotal) }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="order-summary mt-3">
            <div class="summary-row"><span>Tạm tính</span><span>{{ format_price($order->sub_total) }}</span></div>
            @if ($order->discount_amount > 0)
                <div class="summary-row summary-discount">
                    <span>Giảm giá{{ $order->voucher_code ? ' (' . $order->voucher_code . ')' : '' }}</span>
                    <span>-{{ format_price($order->discount_amount) }}</span>
                </div>
            @endif
            <div class="summary-row summary-total"><span>Tổng cộng</span><span>{{ format_price($order->total_amount) }}</span></div>
        </div>
    </div>

    {{-- Cancel action — only allowed while the order is still pending --}}
    @if ($order->status === 'pending')
        <div class="d-flex justify-content-end mt-2 mb-4">
            <form method="POST" action="{{ route('account.orders.cancel', $order->id) }}" class="m-0"
                  data-confirm="Bạn có chắc muốn hủy đơn hàng này?" data-confirm-title="Hủy đơn hàng" data-confirm-type="danger">
                @csrf
                <button type="submit" class="btn-shop-danger" data-loading-text="Đang hủy...">{{ icon('x-circle') }} Hủy đơn hàng</button>
            </form>
        </div>
    @endif
</div>

{{-- Modal đánh giá đơn hàng --}}
<div class="modal fade" id="orderReviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 15px 35px rgba(0,0,0,0.2);overflow:hidden">
            <div class="modal-header" style="background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:16px 20px">
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:22px;color:#f5a623">⭐</span>
                    <h5 class="modal-title fw-bold text-dark m-0">Đánh giá đơn hàng {{ $order->order_code ?: '#' . $order->id }}</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <form id="orderDetailReviewForm">
                <div class="modal-body p-4" style="background:#fff">
                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                    <input type="hidden" name="rating" id="modalRating" value="5">

                    <div class="mb-3 text-center">
                        <div class="fw-bold text-dark" style="font-size:15px">Bạn thấy đơn hàng này thế nào?</div>
                        <div class="d-flex align-items-center justify-content-center gap-2 my-2" id="modalStarBox">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" class="star-btn-big active" data-star="{{ $s }}" style="background:none;border:none;padding:2px 4px;font-size:32px;line-height:1;color:#f5a623;cursor:pointer">★</button>
                            @endfor
                        </div>
                        <div class="fw-bold" id="modalStarLabel" style="color:#ea580c;font-size:14px">5 sao - Rất tuyệt vời</div>
                    </div>

                    <div class="mb-2">
                        <label class="fw-semibold text-secondary mb-1" style="font-size:13px">Nhận xét của bạn về đơn hàng:</label>
                        <textarea class="form-control" name="comment" id="modalComment" rows="4"
                                  placeholder="Chia sẻ cảm nhận về chất lượng hải sản, độ tươi sống, quy cách đóng gói và thời gian giao hàng..."
                                  style="font-size:13.5px;border-radius:8px"></textarea>
                    </div>
                </div>
                <div class="modal-footer" style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:12px 20px">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal" style="border-radius:6px">Hủy</button>
                    <button type="submit" class="btn btn-shop-orange px-4 fw-semibold" id="btnSubmitOrderReview" style="border-radius:6px">Gửi đánh giá đơn hàng</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
(function() {
    var modalEl = document.getElementById('orderReviewModal');
    if (!modalEl) return;

    var modal = new bootstrap.Modal(modalEl);
    var form = document.getElementById('orderDetailReviewForm');
    var ratingInput = document.getElementById('modalRating');
    var commentInput = document.getElementById('modalComment');
    var labelEl = document.getElementById('modalStarLabel');
    var submitBtn = document.getElementById('btnSubmitOrderReview');
    var starBtns = modalEl.querySelectorAll('.star-btn-big');
    var openBtn = document.getElementById('btnOpenOrderReview');
    var CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var STORE_URL = @json(route('review.store'));

    var STAR_LABELS = {
        1: '1 sao - Rất tệ',
        2: '2 sao - Chưa hài lòng',
        3: '3 sao - Bình thường',
        4: '4 sao - Hài lòng',
        5: '5 sao - Rất tuyệt vời'
    };

    function setStar(val) {
        val = parseInt(val, 10) || 5;
        ratingInput.value = val;
        labelEl.textContent = STAR_LABELS[val] || '';
        starBtns.forEach(function(b) {
            var s = parseInt(b.dataset.star, 10);
            b.style.color = s <= val ? '#f5a623' : '#cbd5e1';
        });
    }

    starBtns.forEach(function(b) {
        b.addEventListener('click', function() {
            setStar(b.dataset.star);
        });
    });

    if (openBtn) {
        openBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var rating = parseInt(openBtn.dataset.rating, 10) || 5;
            var comment = openBtn.dataset.comment || '';
            setStar(rating);
            commentInput.value = comment;
            submitBtn.textContent = comment ? 'Cập nhật đánh giá đơn hàng' : 'Gửi đánh giá đơn hàng';
            modal.show();
        });
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        var rating = ratingInput.value;
        var comment = commentInput.value.trim();

        if (!comment) {
            if (window.toast) toast.info('Vui lòng nhập nội dung đánh giá đơn hàng.');
            else alert('Vui lòng nhập nội dung đánh giá đơn hàng.');
            return;
        }

        var origText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang gửi...';

        fetch(STORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                order_id: @json($order->id ?? 0),
                rating: rating,
                comment: comment
            })
        })
        .then(function(res) {
            return res.json().then(function(data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        })
        .then(function(result) {
            submitBtn.disabled = false;
            submitBtn.textContent = origText;

            if (!result.ok) {
                var msg = result.data.message || 'Gửi đánh giá thất bại.';
                if (window.toast) toast.error(msg);
                else alert(msg);
                return;
            }

            modal.hide();
            if (window.toast) toast.success(result.data.message || 'Cảm ơn bạn đã đánh giá đơn hàng!');

            // Cập nhật nút ở trang chi tiết
            if (openBtn) {
                openBtn.className = 'btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1';
                openBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14px" height="14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Đã đánh giá (' + rating + '★)';
                openBtn.dataset.rating = rating;
                openBtn.dataset.comment = comment;
            }

            // Cập nhật badge tất cả các item trong đơn
            document.querySelectorAll('[id^="review-action-wrap-"]').forEach(function(wrap) {
                wrap.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size:12px">' +
                    '<svg xmlns="http://www.w3.org/2000/svg" width="13px" height="13px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> ' +
                    'Đã đánh giá (' + rating + '★)</span>';
            });
        })
        .catch(function(err) {
            submitBtn.disabled = false;
            submitBtn.textContent = origText;
            if (window.toast) toast.error('Có lỗi xảy ra khi gửi đánh giá.');
            else alert('Có lỗi xảy ra khi gửi đánh giá.');
        });
    });
})();
</script>
@endpush
