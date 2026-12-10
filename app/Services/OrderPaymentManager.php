<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderPaymentManager
{
    public function __construct(private readonly OrderPricing $pricing) {}

    public function record(
        User $cashier,
        int $orderId,
        int $amountCents,
        string $method,
        ?string $referenceNumber,
        ?string $notes,
        ?string $submissionKey = null,
    ): Payment {
        abort_unless(! $cashier->trashed() && in_array($cashier->role, ['kasir', 'owner'], true), 403);

        return DB::transaction(function () use ($cashier, $orderId, $amountCents, $method, $referenceNumber, $notes, $submissionKey): Payment {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            $submissionHash = $submissionKey === null ? null : hash('sha256', json_encode([$cashier->id, $amountCents, $method, $referenceNumber, $notes], JSON_THROW_ON_ERROR));

            if ($submissionKey !== null) {
                $existing = $order->payments()->withTrashed()->where('submission_key', $submissionKey)->lockForUpdate()->first();

                if ($existing !== null) {
                    if ($existing->submission_hash !== $submissionHash || $existing->trashed()) {
                        throw ValidationException::withMessages(['paymentAmount' => 'Pengiriman pembayaran ini sudah digunakan. Muat ulang detail pesanan.']);
                    }

                    return $existing;
                }
            }

            if ($order->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'paymentAmount' => 'Pembayaran tidak dapat dicatat untuk order yang dibatalkan.',
                ]);
            }

            $successfulPayments = $order->payments()
                ->where('status', 'berhasil')
                ->lockForUpdate()
                ->get();
            $paidCents = $successfulPayments->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
            $billCents = $this->pricing->amountCents((string) $order->total_amount);
            $remainingCents = $this->remainingCents($order->status, $billCents, $paidCents);

            if ($amountCents < 1 || $amountCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'paymentAmount' => 'Nominal pembayaran harus lebih dari Rp 0 dan tidak boleh melebihi sisa tagihan.',
                ]);
            }

            $payment = $order->payments()->make([
                'received_by' => $cashier->id,
                'amount' => $this->pricing->formatCents($amountCents),
                'method' => $method,
                'status' => 'berhasil',
                'reference_number' => $referenceNumber,
                'paid_at' => now(),
                'notes' => $notes,
            ]);
            $payment->forceFill(['submission_key' => $submissionKey, 'submission_hash' => $submissionHash])->save();

            return $payment;
        }, attempts: 3);
    }

    /**
     * @return array{
     *     payments: Collection<int, Payment>,
     *     totalCents: int,
     *     paidCents: int,
     *     remainingCents: int,
     *     paymentStatus: string
     * }
     */
    public function summary(Order $order): array
    {
        $payments = $order->payments()
            ->withTrashed()
            ->with('receivedBy')
            ->orderByRaw('COALESCE(paid_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();
        $activePayments = $payments->reject(fn (Payment $payment): bool => $payment->trashed());
        $paidCents = $activePayments->where('status', 'berhasil')
            ->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
        $lastRecordedPayment = $activePayments->firstWhere('id', $activePayments->max('id'));

        return ['payments' => $payments, 'paidCents' => $paidCents, ...$this->balance($order, $paidCents, $lastRecordedPayment)];
    }

    /**
     * @param  Builder<Order>  $orders
     */
    public function outstandingCentsForOrders(Builder $orders): int
    {
        $paid = Payment::query()
            ->where('status', 'berhasil')
            ->whereColumn('payments.order_id', 'orders.id')
            ->selectRaw('COALESCE(SUM(ROUND(amount * 100)), 0)');

        return (clone $orders)
            ->where('status', '!=', 'dibatalkan')
            ->select(['id', 'status'])
            ->selectRaw('ROUND(total_amount * 100) as total_cents')
            ->selectSub($paid, 'paid_cents')
            ->toBase()
            ->lazyById(500)
            ->sum(fn (object $order): int => $this->remainingCents(
                $order->status,
                (int) $order->total_cents,
                (int) $order->paid_cents,
            ));
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array<int, string>
     */
    public function queuePaymentStatuses(Collection $orders): array
    {
        if ($orders->isEmpty()) {
            return [];
        }

        $successfulPaymentsByOrder = Payment::query()
            ->select(['id', 'order_id', 'amount'])
            ->whereIn('order_id', $orders->modelKeys())
            ->where('status', 'berhasil')
            ->get()
            ->groupBy('order_id');

        return $orders->mapWithKeys(function (Order $order) use ($successfulPaymentsByOrder): array {
            $paidCents = $successfulPaymentsByOrder->get($order->getKey(), collect())
                ->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
            $paymentStatus = $this->balance($order, $paidCents)['paymentStatus'];
            $badge = match ($paymentStatus) {
                'Dibayar sebagian' => 'Bayar Sebagian',
                'Belum dibayar' => 'Belum Bayar',
                default => $paymentStatus,
            };

            return [$order->getKey() => $badge];
        })->all();
    }

    public function methodLabel(string $method): string
    {
        return match ($method) {
            'tunai' => 'Tunai',
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
            default => 'Lainnya',
        };
    }

    public function statusLabel(Payment $payment): string
    {
        $label = match ($payment->status) {
            'berhasil' => 'Berhasil',
            'menunggu' => 'Menunggu konfirmasi',
            'gagal' => 'Gagal',
            'dikembalikan' => 'Dikembalikan',
            default => ucfirst($payment->status),
        };

        return $payment->trashed() ? 'Dihapus · '.$label : $label;
    }

    /**
     * @return array{totalCents: int, remainingCents: int, paymentStatus: string}
     */
    private function balance(Order $order, int $paidCents, ?Payment $latestPayment = null): array
    {
        $totalCents = $this->pricing->amountCents((string) $order->total_amount);
        $remainingCents = $this->remainingCents($order->status, $totalCents, $paidCents);
        $paymentStatus = match (true) {
            $order->status === 'dibatalkan' => 'Tidak ditagih',
            $totalCents === 0 => 'Tanpa tagihan',
            $remainingCents === 0 => 'Lunas',
            $paidCents > 0 => 'Dibayar sebagian',
            in_array($latestPayment?->status, ['menunggu', 'gagal', 'dikembalikan'], true) => $this->statusLabel($latestPayment),
            default => 'Belum dibayar',
        };

        return compact('totalCents', 'remainingCents', 'paymentStatus');
    }

    private function remainingCents(string $orderStatus, int $totalCents, int $paidCents): int
    {
        return $orderStatus === 'dibatalkan' ? 0 : max(0, $totalCents - $paidCents);
    }
}
