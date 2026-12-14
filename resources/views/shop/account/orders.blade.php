@extends('shop.account.layout')

@section('title', 'Đơn hàng của tôi - Hải Sản Tươi Ngon')

@push('styles')
<style>
.btn-order-review {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all 0.2s ease;
    text-decoration: none;
    white-space: nowrap;
}
.btn-order-review.unreviewed {
    background: #f97316;
    color: #ffffff;
    box-shadow: 0 2px 4px rgba(249, 115, 22, 0.25);
}
.btn-order-review.unreviewed:hover {
    background: #ea580c;
    color: #ffffff;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(249, 115, 22, 0.35);
}
.btn-order-review.reviewed {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.btn-order-review.reviewed:hover {
    background: #d1fae5;
    color: #065f46;
}

/* Modal review styles */
.star-rating-main {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 12px 0;
}
.star-btn-big {
    background: none;
    border: none;
    padding: 2px 4px;
    cursor: pointer;
    color: #cbd5e1;
    font-size: 34px;
    line-height: 1;
    transition: transform 0.15s ease, color 0.15s ease;
}
.star-btn-big:hover {
    transform: scale(1.2);
}
.star-btn-big.active {
    color: #f5a623;
}
.star-main-label {
    text-align: center;
    font-size: 14.5px;
    font-weight: 700;
    color: #ea580c;
    min-height: 22px;
}
.order-summary-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
}
.order-summary-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 6px 0;
}
.order-summary-item:not(:last-child) {
    border-bottom: 1px dashed #e2e8f0;
}
</style>
@endpush

@section('account')
@php
    $deliveredOrdersData = [];
    foreach ($orders as $o) {
        if ($o->status === 'delivered') {
            $orderItems = [];
            $foundReview = null;
            foreach ($o->items as $it) {
                if (! $it->product_id) continue;
                $rv = $userReviews->get($it->product_id);
                if ($rv && ! $foundReview) {
                    $foundReview = $rv;
                }
                $orderItems[] = [
                    'product_id'   => $it->product_id,
                    'product_name' => $it->product_name,
                    'image'        => img_url($it->display_image, asset('images/logo.png')),
                    'quantity'     => $it->quantity,
                    'unit'         => $it->unit,
                    'price'        => $it->price,
                ];
            }
            $deliveredOrdersData[$o->id] = [
                'id'          => $o->id,
                'code'        => $o->order_code ?: ('#' . $o->id),
                'items'       => $orderItems,
                'is_reviewed' => $foundReview ? true : false,
                'rating'      => $foundReview ? (int)$foundReview->rating : 5,
                'comment'     => $foundReview ? (string)$foundReview->comment : '',
            ];
        }
    }
@endphp

<div class="shop-panel">
    <h1 class="shop-panel-title h5 mb-4">Đơn hàng của tôi</h1>
    //Kiểm tra xem có đơn hàng không
    @if ($orders->isEmpty())
        <div class="shop-empty text-center py-5">
            {{ icon('shopping-bag', 56, 'mb-3 text-muted') }}
            <p class="mb-3">Bạn chưa có đơn hàng nào</p>
            <a href="{{ url('/san-pham') }}" class="btn-shop-orange">Mua sắm ngay</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle shop-order-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày</th>
                        <th class="text-center">Số SP</th>
                        <th class="text-end">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    //duyệt từng đơn và hiển thị mã đơn, ngày đặt, số sản phẩm, tổng tiền và trạng thái.
                    @foreach ($orders as $o)
                        <tr>
                            <td class="fw-semibold">#{{ $o->id }}</td>
                            <td>{{ format_date($o->created_at) }}</td>
                            <td class="text-center">{{ $o->items_count ?? 0 }}</td>
                            <td class="text-end fw-semibold">
                                {{ format_price($o->total_amount) }}
                                @if ($o->payment_method === 'vnpay')
                                    <div><span class="badge-vnpay" style="font-size:10.5px">{{ $o->payment_status === 'paid' ? 'VNPay ✓' : 'VNPay - chưa TT' }}</span></div>
                                @endif
                            </td>
                            <td><span class="order-status-badge osb-{{ $o->status }}">{{ status_label($o->status) }}</span></td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center justify-content-end gap-2 flex-wrap">
                                    @if ($o->status === 'delivered')
                                        @php
                                            $orderData = $deliveredOrdersData[$o->id] ?? null;
                                            $isRev = $orderData && $orderData['is_reviewed'];
                                        @endphp
                                        @if ($isRev)
                                            <button type="button" class="btn-order-review reviewed btn-open-order-review" data-order-id="{{ $o->id }}" title="Xem hoặc sửa đánh giá đơn hàng">
                                                {{ icon('check-circle', 14) }} Đã đánh giá
                                            </button>
                                        @else
                                            <button type="button" class="btn-order-review unreviewed btn-open-order-review" data-order-id="{{ $o->id }}" title="Đánh giá đơn hàng này">
                                                {{ icon('star', 14, '', '#fff') }} Đánh giá
                                            </button>
                                        @endif
                                    @endif
                                    <a href="{{ route('account.orders.show', $o->id) }}" class="shop-link-action">{{ icon('eye') }} Xem chi tiết</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Modal đánh giá toàn bộ đơn hàng (1 lần cho cả đơn) --}}
<div class="modal fade" id="orderReviewModal" tabindex="-1" aria-labelledby="orderReviewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 15px 35px rgba(0,0,0,0.2);overflow:hidden">
            <div class="modal-header" style="background:#f8fafc;border-bottom:1px solid #e2e8f0;padding:16px 22px">
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:22px;color:#f5a623">⭐</span>
                    <h5 class="modal-title fw-bold text-dark m-0" id="orderReviewModalTitle">Đánh giá đơn hàng</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            
            <form id="orderReviewForm">
                <div class="modal-body p-4" style="background:#fff">
                    <input type="hidden" id="modalOrderId" name="order_id" value="">
                    <input type="hidden" id="modalRating" name="rating" value="5">

                    {{-- Danh sách sản phẩm trong đơn --}}
                    <div class="mb-3">
                        <label class="fw-bold text-secondary mb-2" style="font-size:13px;text-transform:uppercase;letter-spacing:0.5px">Sản phẩm trong đơn hàng:</label>
                        <div class="order-summary-box" id="modalOrderItemsBox" style="max-height:160px;overflow-y:auto">
                            {{-- Rendered by JS --}}
                        </div>
                    </div>

                    {{-- Chọn số sao chung cho cả đơn --}}
                    <div class="my-4 text-center">
                        <div class="fw-bold text-dark" style="font-size:15px">Bạn thấy đơn hàng này thế nào?</div>
                        <div class="star-rating-main" id="modalStarRatingBox">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" class="star-btn-big active" data-star="{{ $s }}" title="{{ $s }} sao">★</button>
                            @endfor
                        </div>
                        <div class="star-main-label" id="modalStarLabel">5 sao - Rất tuyệt vời</div>
                    </div>

                    {{-- Nhận xét chung cho cả đơn --}}
                    <div class="mb-2">
                        <label class="fw-semibold text-secondary mb-1" style="font-size:13px">Nhận xét của bạn về đơn hàng:</label>
                        <textarea class="form-control" name="comment" id="modalComment" rows="4"
                                  placeholder="Chia sẻ cảm nhận về chất lượng hải sản, độ tươi sống, quy cách đóng gói và thời gian giao hàng..."
                                  style="font-size:14px;border-radius:8px"></textarea>
                    </div>
                </div>

                <div class="modal-footer" style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 22px">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal" style="border-radius:6px">Hủy</button>
                    <button type="submit" class="btn btn-shop-orange px-4 fw-semibold" id="btnSubmitOrderReview" style="border-radius:6px;font-size:14px">
                        Gửi đánh giá đơn hàng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function() {
    var DELIVERED_ORDERS = @json($deliveredOrdersData);
    var CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var STORE_URL = @json(route('review.store'));
    var reviewModalEl = document.getElementById('orderReviewModal');
    if (!reviewModalEl) return;

    var reviewModal = new bootstrap.Modal(reviewModalEl);
    var modalTitleEl = document.getElementById('orderReviewModalTitle');
    var modalOrderIdInput = document.getElementById('modalOrderId');
    var modalRatingInput = document.getElementById('modalRating');
    var modalCommentInput = document.getElementById('modalComment');
    var modalOrderItemsBox = document.getElementById('modalOrderItemsBox');
    var modalStarLabel = document.getElementById('modalStarLabel');
    var btnSubmit = document.getElementById('btnSubmitOrderReview');
    var starBtns = reviewModalEl.querySelectorAll('.star-btn-big');
    var currentOrderId = null;

    var STAR_LABELS = {
        1: '1 sao - Rất tệ',
        2: '2 sao - Chưa hài lòng',
        3: '3 sao - Bình thường',
        4: '4 sao - Hài lòng',
        5: '5 sao - Rất tuyệt vời'
    };

    function setStar(val) {
        val = parseInt(val, 10) || 5;
        modalRatingInput.value = val;
        modalStarLabel.textContent = STAR_LABELS[val] || '';
        starBtns.forEach(function(b) {
            var s = parseInt(b.dataset.star, 10);
            if (s <= val) {
                b.classList.add('active');
            } else {
                b.classList.remove('active');
            }
        });
    }

    starBtns.forEach(function(b) {
        b.addEventListener('click', function() {
            setStar(b.dataset.star);
        });
    });

    // Mở modal khi bấm nút Đánh giá ở bảng
    document.querySelectorAll('.btn-open-order-review').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var orderId = btn.dataset.orderId;
            currentOrderId = orderId;
            var orderData = DELIVERED_ORDERS[orderId];
            if (!orderData) return;

            modalOrderIdInput.value = orderId;
            modalTitleEl.textContent = 'Đánh giá đơn hàng ' + (orderData.code || ('#' + orderId));
            
            // Render tóm tắt danh sách sản phẩm
            var itemsHtml = '';
            if (orderData.items && orderData.items.length > 0) {
                orderData.items.forEach(function(it) {
                    itemsHtml += '<div class="order-summary-item">';
                    itemsHtml += '  <img src="' + it.image + '" alt="' + it.product_name + '" class="rounded" style="width:42px;height:42px;object-fit:cover;border:1px solid #e2e8f0;flex-shrink:0">';
                    itemsHtml += '  <div class="flex-grow-1 min-w-0">';
                    itemsHtml += '    <div class="fw-bold text-dark text-truncate" style="font-size:13.5px">' + it.product_name + '</div>';
                    itemsHtml += '    <div class="text-muted" style="font-size:12px">Số lượng: x' + it.quantity + ' ' + (it.unit || '') + '</div>';
                    itemsHtml += '  </div>';
                    itemsHtml += '</div>';
                });
            } else {
                itemsHtml = '<div class="text-muted text-center py-2" style="font-size:13px">Đơn hàng không có sản phẩm.</div>';
            }
            modalOrderItemsBox.innerHTML = itemsHtml;

            // Nạp dữ liệu đánh giá nếu đã từng đánh giá
            var initialRating = orderData.rating || 5;
            setStar(initialRating);
            modalCommentInput.value = orderData.comment || '';
            btnSubmit.textContent = orderData.is_reviewed ? 'Cập nhật đánh giá đơn hàng' : 'Gửi đánh giá đơn hàng';

            reviewModal.show();
        });
    });

    // Submit form đánh giá cả đơn hàng
    document.getElementById('orderReviewForm').addEventListener('submit', function(e) {
        e.preventDefault();
        var orderId = modalOrderIdInput.value;
        var rating = modalRatingInput.value;
        var comment = modalCommentInput.value.trim();

        if (!comment) {
            if (window.toast) toast.info('Vui lòng nhập nội dung nhận xét về đơn hàng.');
            else alert('Vui lòng nhập nội dung nhận xét về đơn hàng.');
            return;
        }

        var origText = btnSubmit.textContent;
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = 'Đang gửi...';

        fetch(STORE_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                order_id: orderId,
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
            btnSubmit.disabled = false;
            btnSubmit.textContent = origText;

            if (!result.ok) {
                var errMsg = result.data.message || 'Gửi đánh giá thất bại.';
                if (window.toast) toast.error(errMsg);
                else alert(errMsg);
                return;
            }

            reviewModal.hide();
            if (window.toast) toast.success(result.data.message || 'Cảm ơn bạn đã đánh giá đơn hàng!');

            // Cập nhật memory cache
            if (currentOrderId && DELIVERED_ORDERS[currentOrderId]) {
                DELIVERED_ORDERS[currentOrderId].is_reviewed = true;
                DELIVERED_ORDERS[currentOrderId].rating = parseInt(rating, 10);
                DELIVERED_ORDERS[currentOrderId].comment = comment;

                // Cập nhật nút ở bảng ngoài
                var tableBtn = document.querySelector('.btn-open-order-review[data-order-id="' + currentOrderId + '"]');
                if (tableBtn) {
                    tableBtn.className = 'btn-order-review reviewed btn-open-order-review';
                    tableBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14px" height="14px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-check-circle"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg> Đã đánh giá';
                    tableBtn.title = 'Xem hoặc sửa đánh giá đơn hàng';
                }
            }
        })
        .catch(function(err) {
            btnSubmit.disabled = false;
            btnSubmit.textContent = origText;
            if (window.toast) toast.error('Có lỗi xảy ra khi gửi đánh giá.');
            else alert('Có lỗi xảy ra khi gửi đánh giá.');
        });
    });
})();
</script>
@endpush
