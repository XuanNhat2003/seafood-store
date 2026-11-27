@extends('layouts.shop')

@section('title', 'Khuyến mãi Giờ Vàng & Ưu đãi - Hải Sản Tươi Ngon')

@section('content')
@php
    $FALLBACK = 'https://placehold.co/400x400/eaf4fc/1577c4?text=Hải+Sản';
    $isLive = $goldenStatus['is_active'];
    $activeSlot = $goldenStatus['active_slot'];
    $nextSlot = $goldenStatus['next_slot'];
    $targetTs = $isLive ? $activeSlot['ends_at_ts'] : ($nextSlot ? $nextSlot['starts_at_ts'] : null);
@endphp

<div class="shop-section" style="padding-top:16px">
    <nav class="shop-breadcrumb mb-3">
        <a href="{{ url('/') }}">Trang chủ</a> / <span>Khuyến mãi giờ vàng</span>
    </nav>

    {{-- HERO GỌN: KHUNG GIỜ VÀNG + ĐẾM NGƯỢC --}}
    <div class="gh-hero {{ $isLive ? 'is-live' : '' }}">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div style="max-width:680px">
                <div class="gh-live-pill mb-2">
                    @if ($isLive)
                        <span class="gh-live-dot"></span>
                        <span>ĐANG DIỄN RA GIỜ VÀNG · ĐỒNG GIẢM {{ $goldenStatus['discount_percent'] }}%</span>
                    @elseif (!$goldenStatus['enabled'])
                        <span>GIỜ VÀNG ĐANG TẠM DỪNG</span>
                    @else
                        <span>⏰ GIỜ VÀNG MỖI NGÀY · ĐỒNG GIẢM {{ $goldenStatus['discount_percent'] }}%</span>
                    @endif
                </div>

                <h3 class="text-white fw-bold mb-1" style="font-size:21px">
                    @if ($isLive)
                        Giờ Vàng {{ $activeSlot['start'] }} – {{ $activeSlot['end'] }} đang đồng giảm {{ $goldenStatus['discount_percent'] }}%!
                    @elseif ($nextSlot)
                        Giờ Vàng tiếp theo: {{ $nextSlot['start'] }} – {{ $nextSlot['end'] }}{{ !empty($nextSlot['is_tomorrow']) ? ' (ngày mai)' : '' }}
                    @else
                        Khuyến mãi Giờ Vàng &amp; Mã giảm giá
                    @endif
                </h3>
                <p class="mb-0 opacity-90" style="font-size:13.5px">
                    @if ($isLive)
                        Giá sản phẩm bên dưới đã giảm <strong>{{ $goldenStatus['discount_percent'] }}%</strong> trên giá gốc (áp dụng tới {{ $activeSlot['end'] }}).
                    @else
                        Đến khung giờ vàng, các sản phẩm bên dưới tự động đồng giảm <strong>{{ $goldenStatus['discount_percent'] }}%</strong> trên giá gốc và tự quay lại giá gốc khi hết giờ.
                    @endif
                </p>

                <div class="gh-slots">
                    @foreach ($goldenStatus['slots'] as $slot)
                        <div class="gh-slot-pill {{ $slot['state'] }}">
                            <span class="fw-bold">{{ $slot['start'] }} – {{ $slot['end'] }}</span>
                            <span>
                                @if ($slot['state'] === 'active')
                                    🔥 Đang mở
                                @elseif ($slot['state'] === 'past')
                                    Đã qua
                                @elseif ($slot['state'] === 'paused')
                                    Tạm ngưng
                                @else
                                    Sắp mở
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($targetTs)
                <div class="gh-countdown-box" id="ghCountdownBox"
                     data-target-ts="{{ $targetTs }}"
                     data-server-ts="{{ $goldenStatus['server_now_ts'] }}">
                    <div style="font-size:12px;font-weight:600;opacity:.92">
                        {{ $isLive ? 'Kết thúc sau' : 'Bắt đầu sau' }}
                    </div>
                    <div class="gh-countdown-digits">
                        <span class="gh-cd-num" id="ghCdH">00</span>
                        <span class="fw-bold">:</span>
                        <span class="gh-cd-num" id="ghCdM">00</span>
                        <span class="fw-bold">:</span>
                        <span class="gh-cd-num" id="ghCdS">00</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- SẢN PHẨM GIỜ VÀNG (5 CỘT GỌN NHƯ TRANG CHỦ) --}}
    <div class="mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="fw-bold mb-0" style="font-size:19px">
                    {{ $isLive ? '⚡ Săn Sale Giờ Vàng' : '⏰ Sản Phẩm Giờ Vàng Sắp Tới' }}
                </h4>
                @if (($goldenStatus['mode'] ?? 'auto') === 'auto')
                    <div class="text-muted small">Tự động làm mới {{ $goldenProducts->count() }} hải sản đa dạng mỗi ngày</div>
                @endif
            </div>
            <a href="#ma-giam-gia" class="btn btn-outline-primary btn-sm fw-semibold">
                {{ icon('tag', 14, 'me-1') }} Mã giảm giá ({{ $vouchers->count() }})
            </a>
        </div>

        @if ($goldenProducts->isEmpty())
            <div class="shop-panel text-center py-4">
                <p class="text-muted mb-2">Chưa có sản phẩm nào trong danh sách Giờ vàng.</p>
                <a href="{{ url('/san-pham') }}" class="btn-shop-blue">Xem tất cả sản phẩm</a>
            </div>
        @else
            <div class="shop-grid shop-grid-5">
                @foreach ($goldenProducts as $product)
                    @php
                        $img = img_url($product->image_url, $FALLBACK);
                        $detailUrl = url('/san-pham/' . $product->slug);
                        $goldenPrice = $product->golden_hour_price;
                        $goldenPct = (int) $goldenStatus['discount_percent'];
                        $savedAmount = max(0, $product->price - $goldenPrice);
                        $inStock = $product->stock_quantity > 0;
                    @endphp
                    <div class="product-card gh-deal-card">
                        <span class="pc-sale {{ $isLive ? 'is-golden' : '' }}" style="{{ $isLive ? '' : 'background:var(--shop-blue-dark)' }}">
                            {{ $isLive ? '⚡ -' . $goldenPct . '%' : '⏰ -' . $goldenPct . '%' }}
                        </span>

                        <a href="{{ $detailUrl }}" class="pc-imgwrap">
                            <img src="{{ $img }}" alt="{{ $product->name }}" loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ $FALLBACK }}'">
                        </a>

                        <div class="pc-body">
                            <a href="{{ $detailUrl }}" class="pc-name">{{ $product->name }}</a>

                            @if ($isLive)
                                <div class="pc-price">
                                    {{ format_price($product->effective_price) }}
                                    <span class="old">{{ format_price($product->price) }}</span>
                                </div>
                                <div class="gh-deal-meta">
                                    Giảm {{ format_price($savedAmount) }} · Còn {{ $product->stock_quantity }} {{ $product->unit }}
                                </div>
                            @else
                                <div class="pc-price" style="color:var(--shop-blue-dark)">
                                    {{ format_price($product->price) }}
                                </div>
                                <div class="gh-preview-box">
                                    Giờ vàng{{ $nextSlot ? ' (' . $nextSlot['start'] . ')' : '' }}: <strong class="text-danger">{{ format_price($goldenPrice) }}</strong>
                                </div>
                            @endif

                            @if ($inStock)
                                <button class="pc-cta" type="button" data-add-to-cart="{{ $product->id }}"
                                        style="{{ $isLive ? 'background:linear-gradient(135deg,#dc2626,#ea580c)' : '' }}">
                                    {{ icon('shopping-cart', null, '', 'none', 'margin-right:6px') }}{{ $isLive ? 'Săn ngay' : 'Thêm vào giỏ' }}
                                </button>
                            @else
                                <button class="pc-cta" type="button" disabled style="opacity:.55;cursor:not-allowed">
                                    Tạm hết hàng
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- KHO MÃ GIẢM GIÁ (VOUCHER) --}}
    <div id="ma-giam-gia" class="pt-2">
        <div class="mb-3">
            <h4 class="fw-bold mb-1" style="font-size:19px">🎟️ Mã khuyến mãi áp dụng thêm khi thanh toán</h4>
            <p class="text-muted small mb-0">Sao chép mã hoặc chọn trực tiếp ở bước thanh toán để giảm thêm trên tổng đơn.</p>
        </div>

        @if ($vouchers->isEmpty())
            <div class="shop-panel text-center py-4 mb-4">
                <p class="text-muted mb-0">Hiện chưa có mã giảm giá nào đang mở.</p>
            </div>
        @else
            <div class="voucher-grid mb-4">
                @foreach ($vouchers as $v)
                    @php
                        $daysLeft = now()->diffInDays($v->expiry_date, false);
                        $soon = $daysLeft >= 0 && $daysLeft <= 3;
                    @endphp
                    <div class="voucher-card">
                        <div class="voucher-card-stub">
                            <div class="vc-tag">Ưu đãi</div>
                            <div class="vc-val">{{ $v->discount_label }}</div>
                        </div>
                        <div class="voucher-card-body">
                            <div>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                                    <span class="voucher-code-pill">{{ $v->code }}</span>
                                    @if ($soon)
                                        <span class="badge bg-warning text-dark" style="font-size:11px">Sắp hết hạn</span>
                                    @endif
                                </div>
                                <div class="voucher-meta fw-semibold text-dark mb-1">{{ $v->condition_label }}</div>
                                <div class="voucher-meta text-muted d-flex align-items-center gap-1">
                                    {{ icon('clock', 12) }}
                                    <span>HSD: <strong>{{ $v->expiry_date->format('d/m/Y') }}</strong></span>
                                </div>
                            </div>

                            <div class="voucher-actions">
                                <button type="button" class="btn-shop-blue" data-copy-code="{{ $v->code }}">
                                    {{ icon('copy', 13) }} <span>Sao chép</span>
                                </button>
                                @if ($hasCartItems)
                                    <a href="{{ route('checkout', ['voucher' => $v->code]) }}" class="btn-shop-orange text-center">
                                        Dùng ngay
                                    </a>
                                @else
                                    <a href="{{ url('/san-pham') }}" class="btn btn-outline-primary text-center fw-semibold">
                                        Chọn hàng
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Hướng dẫn cách dùng --}}
        <div class="shop-panel">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                {{ icon('info', 20, 'text-shop-orange') }} Quy tắc giá Giờ Vàng &amp; Cách dùng mã
            </h5>
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="fw-bold text-primary mb-1">1. Đồng giảm theo giờ vàng</div>
                        <p class="small text-muted mb-0">Khi đến khung giờ vàng, các sản phẩm trong danh sách được đồng giảm <strong>{{ $goldenStatus['discount_percent'] }}%</strong> trên giá gốc (làm tròn 1.000 ₫). Hết giờ tự về giá gốc.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="fw-bold text-primary mb-1">2. Dùng kèm mã giảm giá</div>
                        <p class="small text-muted mb-0">Tại trang <a href="{{ route('checkout') }}">Thanh toán</a>, bấm <strong>Chọn</strong> mã ở danh sách gợi ý hoặc dán mã vào ô <strong>Mã giảm giá</strong> rồi bấm <strong>Áp dụng</strong>.</p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="p-3 rounded border bg-light h-100">
                        <div class="fw-bold text-primary mb-1">3. Kiểm tra trước khi đặt</div>
                        <p class="small text-muted mb-0">Kiểm tra dòng <strong>Giảm giá</strong> và <strong>Tổng thanh toán</strong> đã trừ tiền trước khi bấm <strong>ĐẶT HÀNG</strong>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var box = document.getElementById('ghCountdownBox');
    if (box) {
        var targetTs = parseInt(box.getAttribute('data-target-ts'), 10);
        var serverTs = parseInt(box.getAttribute('data-server-ts'), 10);
        var clientStart = Math.floor(Date.now() / 1000);
        var offset = serverTs - clientStart;
        var hEl = document.getElementById('ghCdH');
        var mEl = document.getElementById('ghCdM');
        var sEl = document.getElementById('ghCdS');
        var pad = function (n) { return n < 10 ? '0' + n : String(n); };

        var tick = function () {
            var nowTs = Math.floor(Date.now() / 1000) + offset;
            var diff = targetTs - nowTs;
            if (diff <= 0) {
                hEl.textContent = '00'; mEl.textContent = '00'; sEl.textContent = '00';
                clearInterval(timer);
                setTimeout(function () { window.location.reload(); }, 1000);
                return;
            }
            var h = Math.floor(diff / 3600);
            var m = Math.floor((diff % 3600) / 60);
            var s = diff % 60;
            hEl.textContent = pad(h);
            mEl.textContent = pad(m);
            sEl.textContent = pad(s);
        };
        tick();
        var timer = setInterval(tick, 1000);
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        document.body.removeChild(ta);
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy-code]');
        if (!btn) return;
        var code = btn.getAttribute('data-copy-code');
        if (!code) return;

        var done = function () {
            toast.success('Đã sao chép mã ' + code);
            var label = btn.querySelector('span');
            if (label) {
                var prev = label.textContent;
                label.textContent = 'Đã sao chép';
                setTimeout(function () { label.textContent = prev; }, 1500);
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done).catch(function () {
                fallbackCopy(code);
                done();
            });
        } else {
            fallbackCopy(code);
            done();
        }
    });
})();
</script>
@endpush
