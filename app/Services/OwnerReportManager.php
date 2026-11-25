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

    public function __construct(private readonly OrderPricing $pricing) {}

    public function successfulCashReceivedCents(string $startDate, string $endDate): int
    {
        [, , $timestampStart, $timestampEnd] = $this->periodBoundaries($startDate, $endDate);

        return $this->successfulPaymentsBetween($timestampStart, $timestampEnd)
            ->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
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

        $orders = Order::query()
            ->whereBetween('received_at', [$timestampStart, $timestampEnd])
            ->get(['id', 'status', 'total_amount']);
        $statusCounts = array_fill_keys(array_keys(self::ORDER_STATUSES), 0);
        $orderValueCents = 0;

        foreach ($orders as $order) {
            $statusCounts[$order->status]++;
            $orderValueCents += $this->pricing->amountCents((string) $order->total_amount);
        }

        $paymentsByOrder = $orders->isEmpty()
            ? collect()
            : Payment::query()
                ->where('status', 'berhasil')
                ->whereHas('order', function (Builder $query) use ($timestampStart, $timestampEnd): void {
                    $query->whereBetween('received_at', [$timestampStart, $timestampEnd]);
                })
                ->get(['id', 'order_id', 'amount'])
                ->groupBy('order_id');
        $outstandingCents = 0;

        foreach ($orders as $order) {
            if ($order->status === 'dibatalkan') {
                continue;
            }

            $paidCents = $paymentsByOrder->get($order->getKey(), collect())
                ->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
            $orderTotalCents = $this->pricing->amountCents((string) $order->total_amount);
            $outstandingCents += max(0, $orderTotalCents - $paidCents);
        }

        $periodPayments = $this->successfulPaymentsBetween($timestampStart, $timestampEnd);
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

        $expenseAmounts = Expense::query()
            ->whereBetween('expense_date', [$localStart->toDateString(), $localEnd->toDateString()])
            ->pluck('amount');
        $expenseCents = $expenseAmounts->sum(fn (string $amount): int => $this->pricing->amountCents($amount));

        return [
            'orderCount' => $orders->count(),
            'orderValueCents' => $orderValueCents,
            'cashReceivedCents' => $cashReceivedCents,
            'outstandingCents' => $outstandingCents,
            'statusCounts' => $statusCounts,
            'cashByDay' => $cashByDay,
            'bestSellingServices' => $bestSellingServices,
            'expenseCount' => $expenseAmounts->count(),
            'expenseCents' => $expenseCents,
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
     * @return Collection<int, Payment>
     */
    private function successfulPaymentsBetween(CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return Payment::query()
            ->where('status', 'berhasil')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['id', 'amount', 'paid_at']);
    }
}
