<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Service;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class OwnerDashboardManager
{
    private const ACTIVE_ORDER_STATUSES = ['diterima', 'diproses', 'siap_diambil'];

    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    private const SUMMARY_STATUSES = ['diterima', 'diproses', 'siap_diambil', 'selesai'];

    private const RECENT_ORDER_LIMIT = 5;

    public function __construct(private readonly OwnerReportManager $reports) {}

    /**
     * @return array{
     *     activeOrderCount: int,
     *     customerCount: int,
     *     activeServiceCount: int,
     *     cashReceivedTodayCents: int,
     *     statusCounts: array<string, int>,
     *     recentOrders: Collection<int, Order>
     * }
     */
    public function summarize(): array
    {
        $statusCounts = array_fill_keys(self::SUMMARY_STATUSES, 0);
        $databaseStatusCounts = Order::query()
            ->whereIn('status', self::SUMMARY_STATUSES)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach ($databaseStatusCounts as $status => $count) {
            $statusCounts[(string) $status] = (int) $count;
        }

        $today = CarbonImmutable::now(self::DISPLAY_TIMEZONE)->toDateString();

        return [
            'activeOrderCount' => array_sum(array_intersect_key(
                $statusCounts,
                array_flip(self::ACTIVE_ORDER_STATUSES),
            )),
            'customerCount' => Customer::query()->count(),
            'activeServiceCount' => Service::query()->where('is_active', true)->count(),
            'cashReceivedTodayCents' => $this->reports->successfulCashReceivedCents($today, $today),
            'statusCounts' => $statusCounts,
            'recentOrders' => Order::query()
                ->with('customer:id,name')
                ->orderByDesc('received_at')
                ->orderByDesc('id')
                ->limit(self::RECENT_ORDER_LIMIT)
                ->get(['id', 'order_number', 'customer_id', 'status', 'total_amount', 'received_at']),
        ];
    }
}
