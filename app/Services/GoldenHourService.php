<?php

namespace App\Services;

use App\Models\Product;
use Carbon\Carbon;

class GoldenHourService
{
    /** @var array|null */
    private static $cachedSettings = null;

    /** @var array */
    private static $cachedDailyProductIds = [];

    public static function storagePath()
    {
        // Đường dẫn file JSON lưu cấu hình Giờ Vàng
        return storage_path('app/golden_hour.json');
    }

    public static function defaultSettings()
    {
        // Cấu hình Giờ Vàng mặc định khi chưa có file lưu trữ
        return [
            'enabled' => true,
            'mode' => 'auto',
            'daily_limit' => 5,
            'discount_percent' => 15,
            'slots' => [
                ['label' => 'Giờ vàng mỗi ngày', 'start' => '15:00', 'end' => '17:00'],
            ],
            'product_ids' => [],
        ];
    }

    public static function settings()
    {
        // Đọc và chuẩn hóa cấu hình Giờ Vàng (có cache trong request)
        if (self::$cachedSettings !== null) {
            return self::$cachedSettings;
        }

        $defaults = self::defaultSettings();
        $path = self::storagePath();
        $raw = [];

        if (is_file($path)) {
            $decoded = json_decode(file_get_contents($path), true);
            if (is_array($decoded)) {
                $raw = $decoded;
            }
        }

        $enabled = array_key_exists('enabled', $raw) ? (bool) $raw['enabled'] : $defaults['enabled'];
        $mode = ($raw['mode'] ?? $defaults['mode']) === 'manual' ? 'manual' : 'auto';
        $dailyLimit = isset($raw['daily_limit']) ? (int) $raw['daily_limit'] : $defaults['daily_limit'];
        $dailyLimit = max(1, min(20, $dailyLimit));
        $discount = isset($raw['discount_percent']) ? (int) $raw['discount_percent'] : $defaults['discount_percent'];
        $discount = max(1, min(80, $discount));
        // Lọc các khung giờ hợp lệ (giờ bắt đầu < giờ kết thúc)
        $slots = [];
        if (!empty($raw['slots']) && is_array($raw['slots'])) {
            foreach ($raw['slots'] as $idx => $s) {
                if (!is_array($s)) {
                    continue;
                }
                $start = self::normalizeTime($s['start'] ?? '');
                $end = self::normalizeTime($s['end'] ?? '');
                if ($start && $end && $start < $end) {
                    $slots[] = [
                        'label' => trim((string) ($s['label'] ?? '')) ?: ('Khung ' . ($idx + 1)),
                        'start' => $start,
                        'end' => $end,
                    ];
                }
            }
        }
        // Nếu không có khung giờ hợp lệ, dùng mặc định
        if (empty($slots)) {
            $slots = $defaults['slots'];
        }
        usort($slots, function ($a, $b) {
            return strcmp($a['start'], $b['start']);
        });

        $productIds = [];
        if (!empty($raw['product_ids']) && is_array($raw['product_ids'])) {
            $productIds = array_values(array_unique(array_filter(array_map('intval', $raw['product_ids']), function ($id) {
                return $id > 0;
            })));
        }

        self::$cachedSettings = [
            'enabled' => $enabled,
            'mode' => $mode,
            'daily_limit' => $dailyLimit,
            'discount_percent' => $discount,
            'slots' => $slots,
            'product_ids' => $productIds,
        ];

        return self::$cachedSettings;
    }

    public static function saveSettings(array $data)
    {
        // Lưu cài đặt Giờ Vàng ra file JSON và xóa cache
        $enabled = !empty($data['enabled']);
        $mode = ($data['mode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $dailyLimit = max(1, min(20, (int) ($data['daily_limit'] ?? 5)));
        $discount = max(1, min(80, (int) ($data['discount_percent'] ?? 15)));

        $slots = [];
        if (!empty($data['slots']) && is_array($data['slots'])) {
            foreach ($data['slots'] as $idx => $s) {
                if (!is_array($s)) {
                    continue;
                }
                $start = self::normalizeTime($s['start'] ?? '');
                $end = self::normalizeTime($s['end'] ?? '');
                if ($start && $end && $start < $end) {
                    $slots[] = [
                        'label' => mb_substr(trim((string) ($s['label'] ?? '')) ?: ('Khung ' . ($idx + 1)), 0, 50),
                        'start' => $start,
                        'end' => $end,
                    ];
                }
            }
        }
        if (empty($slots)) {
            return 'Vui lòng cấu hình ít nhất 1 khung giờ hợp lệ (giờ bắt đầu nhỏ hơn giờ kết thúc).';
        }
        usort($slots, function ($a, $b) {
            return strcmp($a['start'], $b['start']);
        });
        // Lọc danh sách ID sản phẩm hợp lệ (số nguyên dương, không trùng lặp)
        $productIds = [];
        if (!empty($data['product_ids']) && is_array($data['product_ids'])) {
            $productIds = array_values(array_unique(array_filter(array_map('intval', $data['product_ids']), function ($id) {
                return $id > 0;
            })));
        }

        $payload = [
            'enabled' => $enabled,
            'mode' => $mode,
            'daily_limit' => $dailyLimit,
            'discount_percent' => $discount,
            'slots' => $slots,
            'product_ids' => $productIds,
        ];

        $dir = dirname(self::storagePath());
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents(self::storagePath(), json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        self::$cachedSettings = null;
        self::$cachedDailyProductIds = [];

        return true;
    }

    public static function clearCache()
    {
        // Xóa cache cài đặt và danh sách sản phẩm Giờ Vàng
        self::$cachedSettings = null;
        self::$cachedDailyProductIds = [];
    }

    /**
     * Danh sách ID sản phẩm tham gia Giờ Vàng:
     * - Chế độ manual (có chọn SP): dùng đúng danh sách Admin đã chọn.
     * - Chế độ auto: tự xoay vòng mỗi ngày trên các SP còn hàng, ưu tiên đa dạng theo danh mục gốc.
     */
    public static function effectiveProductIds(Carbon $now = null)
    {
        $settings = self::settings();
        if ($settings['mode'] === 'manual' && !empty($settings['product_ids'])) {
            return $settings['product_ids'];
        }

        $tz = config('app.timezone', 'Asia/Ho_Chi_Minh');
        $dateKey = ($now ? $now->copy()->setTimezone($tz) : Carbon::now($tz))->format('Y-m-d');
        $limit = $settings['daily_limit'];
        $cacheKey = $dateKey . ':' . $limit;

        if (isset(self::$cachedDailyProductIds[$cacheKey])) {
            return self::$cachedDailyProductIds[$cacheKey];
        }

        $pool = Product::with('category:id,parent_id')
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->get(['id', 'category_id']);

        if ($pool->isEmpty()) {
            return self::$cachedDailyProductIds[$cacheKey] = [];
        }

        // Nhóm theo danh mục gốc để mỗi ngày có đủ loại (Tôm, Cua, Cá, Mực, Ốc...)
        $buckets = [];
        foreach ($pool as $p) {
            $rootId = $p->category ? ($p->category->parent_id ?: $p->category->id) : 0;
            $buckets[$rootId][] = (int) $p->id;
        }

        // Xáo trộn cố định theo ngày (mỗi ngày 1 thứ tự khác nhau, giữ nguyên trong suốt ngày hôm đó)
        foreach ($buckets as $rootId => &$ids) {
            usort($ids, function ($a, $b) use ($dateKey) {
                return crc32($dateKey . '|p|' . $a) <=> crc32($dateKey . '|p|' . $b);
            });
        }
        unset($ids);

        $rootKeys = array_keys($buckets);
        usort($rootKeys, function ($a, $b) use ($dateKey) {
            return crc32($dateKey . '|c|' . $a) <=> crc32($dateKey . '|c|' . $b);
        });

        $picked = [];
        $round = 0;
        while (count($picked) < $limit) {
            $addedInRound = false;
            foreach ($rootKeys as $rk) {
                if (isset($buckets[$rk][$round])) {
                    $picked[] = $buckets[$rk][$round];
                    $addedInRound = true;
                    if (count($picked) >= $limit) {
                        break;
                    }
                }
            }
            if (!$addedInRound) {
                break;
            }
            $round++;
        }

        return self::$cachedDailyProductIds[$cacheKey] = $picked;
    }

    public static function isProductIncluded($productId)
    {
        // Kiểm tra sản phẩm có nằm trong danh sách Giờ Vàng hôm nay không
        return in_array((int) $productId, self::effectiveProductIds(), true);
    }

    public static function status(Carbon $now = null)
    {
        // Tính trạng thái Giờ Vàng hiện tại (đang diễn ra, khung sắp tới, danh sách khung giờ)
        $settings = self::settings();
        $tz = config('app.timezone', 'Asia/Ho_Chi_Minh');
        $now = $now ? $now->copy()->setTimezone($tz) : Carbon::now($tz);
        $today = $now->format('Y-m-d');

        $activeSlot = null;
        $nextSlot = null;
        $slotsWithState = [];

        foreach ($settings['slots'] as $slot) {
            $startAt = Carbon::createFromFormat('Y-m-d H:i', $today . ' ' . $slot['start'], $tz);
            $endAt = Carbon::createFromFormat('Y-m-d H:i', $today . ' ' . $slot['end'], $tz);

            $state = 'upcoming';
            if ($now->gte($endAt)) {
                $state = 'past';
            } elseif ($settings['enabled'] && $now->gte($startAt) && $now->lt($endAt)) {
                $state = 'active';
            }

            $enriched = [
                'label' => $slot['label'],
                'start' => $slot['start'],
                'end' => $slot['end'],
                'state' => $settings['enabled'] ? $state : 'paused',
                'starts_at_ts' => $startAt->timestamp,
                'ends_at_ts' => $endAt->timestamp,
            ];
            $slotsWithState[] = $enriched;

            if ($state === 'active' && $activeSlot === null) {
                $activeSlot = $enriched;
            }
            if ($now->lt($startAt) && $nextSlot === null) {
                $nextSlot = $enriched + ['is_tomorrow' => false];
            }
        }

        if ($settings['enabled'] && $activeSlot === null && $nextSlot === null && !empty($settings['slots'])) {
            $first = $settings['slots'][0];
            $tomorrowStart = Carbon::createFromFormat('Y-m-d H:i', $now->copy()->addDay()->format('Y-m-d') . ' ' . $first['start'], $tz);
            $tomorrowEnd = Carbon::createFromFormat('Y-m-d H:i', $now->copy()->addDay()->format('Y-m-d') . ' ' . $first['end'], $tz);
            $nextSlot = [
                'label' => $first['label'],
                'start' => $first['start'],
                'end' => $first['end'],
                'state' => 'upcoming',
                'starts_at_ts' => $tomorrowStart->timestamp,
                'ends_at_ts' => $tomorrowEnd->timestamp,
                'is_tomorrow' => true,
            ];
        }

        return [
            'enabled' => $settings['enabled'],
            'is_active' => $settings['enabled'] && $activeSlot !== null,
            'mode' => $settings['mode'],
            'daily_limit' => $settings['daily_limit'],
            'discount_percent' => $settings['discount_percent'],
            'active_slot' => $activeSlot,
            'next_slot' => $nextSlot,
            'slots' => $slotsWithState,
            'server_now_ts' => $now->timestamp,
        ];
    }

    public static function isActiveNow(Carbon $now = null)
    {
        // Kiểm tra hiện tại có đang trong khung Giờ Vàng không
        $st = self::status($now);
        return $st['is_active'];
    }

    /** Tính giá Giờ vàng trực tiếp trên giá gốc (làm tròn hàng nghìn cho đẹp và luôn thấp hơn giá gốc) */
    public static function goldenPriceFor(Product $product)
    {
        $base = (float) $product->price;

        if ($base <= 0) {
            return 0.0;
        }

        $pct = self::settings()['discount_percent'];
        $raw = $base * (100 - $pct) / 100;
        $rounded = $raw >= 10000 ? round($raw / 1000) * 1000 : round($raw);

        if ($rounded >= $base) {
            $rounded = max(1000, $base - 1000);
        }

        return (float) max(0, $rounded);
    }

    public static function products()
    {
        // Lấy danh sách Model sản phẩm Giờ Vàng theo đúng thứ tự đã chọn
        $ids = self::effectiveProductIds();
        if (empty($ids)) {
            return collect();
        }

        $items = Product::where('is_active', true)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)->map(function ($id) use ($items) {
            return $items->get($id);
        })->filter()->values();
    }

    private static function normalizeTime($value)
    {
        // Chuẩn hóa chuỗi giờ về định dạng HH:MM (trả về null nếu sai định dạng)
        $value = trim((string) $value);
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $value, $m)) {
            return null;
        }
        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }
}
