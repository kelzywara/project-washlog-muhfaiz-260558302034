<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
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
    ): Payment {
        abort_unless($cashier->role === 'kasir', 403);

        return DB::transaction(function () use ($cashier, $orderId, $amountCents, $method, $referenceNumber, $notes): Payment {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();
            abort_unless($order->created_by === $cashier->id, 404);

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
            $remainingCents = max(0, $billCents - $paidCents);

            if ($amountCents < 1 || $amountCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'paymentAmount' => 'Nominal pembayaran harus lebih dari Rp 0 dan tidak boleh melebihi sisa tagihan.',
                ]);
            }

            return $order->payments()->create([
                'received_by' => $cashier->id,
                'amount' => $this->pricing->formatCents($amountCents),
                'method' => $method,
                'status' => 'berhasil',
                'reference_number' => $referenceNumber,
                'paid_at' => now(),
                'notes' => $notes,
            ]);
        });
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
            ->orderByDesc('id')
            ->get();
        $totalCents = $this->pricing->amountCents((string) $order->total_amount);
        $paidCents = $payments
            ->filter(fn (Payment $payment): bool => ! $payment->trashed() && $payment->status === 'berhasil')
            ->sum(fn (Payment $payment): int => $this->pricing->amountCents((string) $payment->amount));
        $remainingCents = max(0, $totalCents - $paidCents);
        $paymentStatus = $this->paymentStatus($payments, $totalCents, $paidCents);

        return compact('payments', 'totalCents', 'paidCents', 'remainingCents', 'paymentStatus');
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
            $totalCents = $this->pricing->amountCents((string) $order->total_amount);

            return [$order->getKey() => $this->queuePaymentStatus($totalCents, $paidCents)];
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
     * @param  Collection<int, Payment>  $payments
     */
    private function paymentStatus(Collection $payments, int $totalCents, int $paidCents): string
    {
        if ($this->isFullyPaid($totalCents, $paidCents)) {
            return 'Lunas';
        }

        if ($paidCents > 0) {
            return 'Dibayar sebagian';
        }

        $latestPayment = $payments->first(fn (Payment $payment): bool => ! $payment->trashed());

        return match ($latestPayment?->status) {
            'menunggu' => 'Menunggu konfirmasi',
            'gagal' => 'Gagal',
            'dikembalikan' => 'Dikembalikan',
            default => 'Belum dibayar',
        };
    }

    private function queuePaymentStatus(int $totalCents, int $paidCents): string
    {
        if ($paidCents <= 0) {
            return 'Belum Bayar';
        }

        return $this->isFullyPaid($totalCents, $paidCents) ? 'Lunas' : 'Bayar Sebagian';
    }

    private function isFullyPaid(int $totalCents, int $paidCents): bool
    {
        return $totalCents > 0 && $paidCents >= $totalCents;
    }
}
