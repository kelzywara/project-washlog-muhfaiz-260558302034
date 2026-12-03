<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class OwnerReportManager
{
    private const DISPLAY_TIMEZONE = 'Asia/Jakarta';

    private const ORDER_STATUSES = [
        'diterima' => 'Diterima',
        'diproses' => 'Diproses',
        'siap_diambil' => 'Siap diambil',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function __construct(
        private readonly OrderPricing $pricing,
        private readonly OrderPaymentManager $payments,
    ) {}

    public function successfulCashReceivedCents(string $startDate, string $endDate): int
    {
        [, , $timestampStart, $timestampEnd] = $this->periodBoundaries($startDate, $endDate);

        return (int) $this->successfulPaymentsBetween($timestampStart, $timestampEnd)
            ->selectRaw('COALESCE(SUM(ROUND(amount * 100)), 0) as cents')->value('cents');
    }

    /**
     * @return array{
     *     orderCount: int,
     *     orderValueCents: int,
     *     cashReceivedCents: int,
     *     outstandingCents: int,
     *     statusCounts: array<string, int>,
     *     cashByDay: array<int, array{date: string, label: string, fullDate: string, amountCents: int}>,
     *     bestSellingServices: Collection<int, OrderItem>,
     *     expenseCount: int,
     *     expenseCents: int
     * }
     */
    public function summarize(string $startDate, string $endDate): array
    {
        [$localStart, $localEnd, $timestampStart, $timestampEnd] = $this->periodBoundaries($startDate, $endDate);

        $orders = Order::query()->whereBetween('received_at', [$timestampStart, $timestampEnd]);
        $orderGroups = (clone $orders)
            ->select('status')->selectRaw('COUNT(*) as order_count, SUM(ROUND(total_amount * 100)) as value_cents')
            ->groupBy('status')->get();
        $statusCounts = array_fill_keys(array_keys(self::ORDER_STATUSES), 0);
        $orderValueCents = 0;

        foreach ($orderGroups as $group) {
            $statusCounts[$group->status] = (int) $group->order_count;
            $orderValueCents += (int) $group->value_cents;
        }

        $outstandingCents = $this->payments->outstandingCentsForOrders($orders);

        $periodPayments = $this->successfulPaymentsBetween($timestampStart, $timestampEnd)
            ->select(['id', 'amount', 'paid_at'])->lazyById(500);
        $cashByDate = [];

        for ($date = $localStart->startOfDay(); $date->lessThanOrEqualTo($localEnd->startOfDay()); $date = $date->addDay()) {
            $cashByDate[$date->toDateString()] = 0;
        }

        $cashReceivedCents = 0;

        foreach ($periodPayments as $payment) {
            $amountCents = $this->pricing->amountCents((string) $payment->amount);
            $cashReceivedCents += $amountCents;
            $localPaymentDate = CarbonImmutable::instance($payment->paid_at)
                ->setTimezone(self::DISPLAY_TIMEZONE)
                ->toDateString();

            if (array_key_exists($localPaymentDate, $cashByDate)) {
                $cashByDate[$localPaymentDate] += $amountCents;
            }
        }

        $cashByDay = [];

        foreach ($cashByDate as $date => $amountCents) {
            $localDate = CarbonImmutable::parse($date, self::DISPLAY_TIMEZONE);
            $cashByDay[] = [
                'date' => $date,
                'label' => $localDate->locale('id')->translatedFormat('d M'),
                'fullDate' => $localDate->locale('id')->translatedFormat('d F Y'),
                'amountCents' => $amountCents,
            ];
        }

        $bestSellingServices = OrderItem::query()
            ->select(['service_name', 'unit'])
            ->selectRaw('SUM(quantity) as total_quantity')
            ->whereHas('order', function (Builder $query) use ($timestampStart, $timestampEnd): void {
                $query->whereBetween('received_at', [$timestampStart, $timestampEnd])
                    ->where('status', '!=', 'dibatalkan');
            })
            ->groupBy('service_name', 'unit')
            ->orderByDesc('total_quantity')
            ->orderBy('service_name')
            ->limit(5)
            ->get();

        $expenses = Expense::query()
            ->where('expense_date', '>=', $localStart->toDateString())
            ->where('expense_date', '<', $localEnd->addDay()->toDateString())
            ->selectRaw('COUNT(*) as entry_count, COALESCE(SUM(ROUND(amount * 100)), 0) as cents')->first();

        return [
            'orderCount' => array_sum($statusCounts),
            'orderValueCents' => $orderValueCents,
            'cashReceivedCents' => $cashReceivedCents,
            'outstandingCents' => $outstandingCents,
            'statusCounts' => $statusCounts,
            'cashByDay' => $cashByDay,
            'bestSellingServices' => $bestSellingServices,
            'expenseCount' => (int) $expenses->entry_count,
            'expenseCents' => (int) $expenses->cents,
        ];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable, CarbonImmutable, CarbonImmutable}
     */
    private function periodBoundaries(string $startDate, string $endDate): array
    {
        $localStart = CarbonImmutable::parse($startDate, self::DISPLAY_TIMEZONE)->startOfDay();
        $localEnd = CarbonImmutable::parse($endDate, self::DISPLAY_TIMEZONE)->endOfDay();
        $databaseTimezone = (string) config('app.timezone', 'UTC');

        return [
            $localStart,
            $localEnd,
            $localStart->setTimezone($databaseTimezone),
            $localEnd->setTimezone($databaseTimezone),
        ];
    }

    /**
     * @return Builder<Payment>
     */
    private function successfulPaymentsBetween(CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return Payment::query()
            ->where('status', 'berhasil')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end]);
    }
}
