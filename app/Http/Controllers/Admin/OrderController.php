<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    const PAGE_SIZE = 10;

    /** GET /admin/orders?page=1&status=...&search=... (port AdminOrderController.GetAll) */
    public function index(Request $request)
    {
        // Hiển thị danh sách đơn hàng (lọc theo trạng thái và tìm theo mã đơn/tên/SĐT)
        // Query string có thể là mảng (?status[]=x) => bỏ qua thay vì lỗi 500 "Array to string conversion"
        $status = is_string($request->query('status')) ? trim($request->query('status')) : '';
        $search = is_string($request->query('search')) ? $request->query('search') : '';

        $query = Order::query()->withCount('items');

        if ($status !== '') {
            $query->where('status', $status);
        }

        $keyword = mb_strtolower(trim($search));
        if ($keyword !== '') {
            // Tìm chuỗi con theo nghĩa đen (như .NET Contains): escape ký tự đại diện % _ của LIKE
            $like = '%' . addcslashes($keyword, '\\%_') . '%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(order_code) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(full_name) LIKE ?', [$like])
                    ->orWhere('phone', 'like', $like);
            });
        }

        $orders = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        // ?page vượt quá số trang (vd. sau khi lọc) => về trang cuối thay vì "Hiển thị 981 - 21 trên 21"
        if ($orders->total() > 0 && $orders->currentPage() > $orders->lastPage()) {
            return redirect($orders->url($orders->lastPage()));
        }

        $pageSize = self::PAGE_SIZE;

        return view('admin.orders', compact('orders', 'status', 'search', 'pageSize'));
    }

    /** GET /admin/orders/{id} → JSON chi tiết (OrderDto) */
    public function show($id)
    {
        // Trả về JSON chi tiết một đơn hàng (kèm danh sách sản phẩm và người đặt)
        $order = Order::with(['items.product', 'user'])->find($id);
        if (! $order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        return response()->json($order->toDetailArray());
    }

    /** PUT /admin/orders/{id}/status  body {status} (port AdminOrderController.UpdateStatus) */
    public function updateStatus(Request $request, $id)
    {
        // Cập nhật trạng thái một đơn hàng (có kiểm tra luồng chuyển trạng thái và gửi email)
        if (! Order::whereKey($id)->exists()) {
            return response()->json(['message' => 'Order not found.'], 404);
        }

        $rawStatus = $request->input('status', '');
        $newStatus = is_string($rawStatus) ? mb_strtolower(trim($rawStatus)) : '';

        // Khóa dòng đơn hàng trong transaction: kiểm tra chuyển trạng thái + hoàn kho dựa trên
        // trạng thái mới nhất, nên 2 request hủy đồng thời không thể hoàn kho 2 lần.
        $error = null;
        $order = DB::transaction(function () use ($id, $newStatus, &$error) {
            $order = Order::whereKey($id)->lockForUpdate()->first();
            if (! $order) {
                $error = 'Order not found.';
                return null;
            }

            if (! self::isValidTransition($order->status, $newStatus)) {
                $error = "Invalid status transition from '{$order->status}' to '{$newStatus}'.";
                return $order;
            }

            $this->applyStatusChange($order, $newStatus);

            return $order;
        });

        if ($error !== null) {
            return response()->json(['message' => $error], $order ? 400 : 404);
        }

        $order->load(['items.product', 'user']);

        // Thông báo khách hàng (best-effort, OrderMailer đã try/catch bên trong)
        if ($order->user && ! empty($order->user->email)) {
            OrderMailer::sendStatusUpdate($order, $order->user->email);
        }

        return response()->json(array_merge(
            ['message' => 'Cập nhật trạng thái đơn hàng thành công!'],
            $order->toDetailArray()
        ));
    }

    /** PUT /admin/orders/bulk-status  body {ids: int[], status: string} */
    public function bulkStatus(Request $request)
    {
        // Cập nhật trạng thái hàng loạt cho nhiều đơn hàng được chọn
        $rawIds = $request->input('ids', []);
        if (! is_array($rawIds)) {
            return response()->json(['message' => 'Danh sách đơn hàng không hợp lệ.'], 400);
        }

        $ids = array_values(array_unique(array_filter(array_map(function ($id) {
            return is_numeric($id) ? (int) $id : 0;
        }, $rawIds), function ($id) {
            return $id > 0;
        })));

        if (empty($ids)) {
            return response()->json(['message' => 'Vui lòng chọn ít nhất 1 đơn hàng.'], 400);
        }

        $rawStatus = $request->input('status', '');
        $newStatus = is_string($rawStatus) ? mb_strtolower(trim($rawStatus)) : '';
        if (! in_array($newStatus, ['confirmed', 'shipping', 'delivered', 'cancelled'], true)) {
            return response()->json(['message' => 'Trạng thái cập nhật hàng loạt không hợp lệ.'], 400);
        }

        $updated = [];
        $skipped = 0;

        DB::transaction(function () use ($ids, $newStatus, &$updated, &$skipped) {
            $orders = Order::whereIn('id', $ids)->lockForUpdate()->get();
            foreach ($orders as $order) {
                if ($newStatus === 'cancelled' && in_array($order->status, ['delivered', 'cancelled'], true)) {
                    $skipped++;
                    continue;
                }
                if (! self::isValidTransition($order->status, $newStatus)) {
                    $skipped++;
                    continue;
                }
                $this->applyStatusChange($order, $newStatus);
                $updated[] = $order;
            }
        });

        if (empty($updated)) {
            return response()->json(['message' => 'Không có đơn hàng nào hợp lệ để chuyển sang trạng thái này.'], 400);
        }

        foreach ($updated as $order) {
            $order->load(['items.product', 'user']);
            if ($order->user && ! empty($order->user->email)) {
                OrderMailer::sendStatusUpdate($order, $order->user->email);
            }
        }

        $msg = 'Đã cập nhật ' . count($updated) . ' đơn hàng thành công!';
        if ($skipped > 0) {
            $msg .= " (Bỏ qua {$skipped} đơn không đúng trạng thái)";
        }

        return response()->json([
            'message' => $msg,
            'updatedCount' => count($updated),
            'skippedCount' => $skipped,
            'orders' => array_map(function (Order $o) {
                return $o->toDetailArray();
            }, $updated),
        ]);
    }

    private function applyStatusChange(Order $order, $newStatus)
    {
        // Áp dụng thay đổi trạng thái (hoàn kho nếu hủy, đánh dấu đã thanh toán nếu đã giao)
        // Hủy đơn chưa bị hủy => hoàn lại tồn kho cho từng sản phẩm
        if ($newStatus === 'cancelled' && $order->status !== 'cancelled') {
            foreach ($order->items()->get() as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->increment('stock_quantity', (int) $item->quantity);
                }
            }
        }

        $order->status = $newStatus;

        if ($newStatus === 'delivered') {
            $order->payment_status = 'paid';
            if (! $order->paid_at) {
                $order->paid_at = now();
            }
        }

        $order->save();
    }

    private static function isValidTransition($current, $next)
    {
        // Kiểm tra chuyển trạng thái có đúng thứ tự pending → confirmed → shipping → delivered (hoặc hủy) không
        if ($next === null || trim($next) === '') {
            return false;
        }

        // Mọi trạng thái đều có thể chuyển sang "cancelled"
        if ($next === 'cancelled') {
            return true;
        }

        $allowed = [
            'pending'   => 'confirmed',
            'confirmed' => 'shipping',
            'shipping'  => 'delivered',
        ];

        return isset($allowed[$current]) && $allowed[$current] === $next;
    }
}
