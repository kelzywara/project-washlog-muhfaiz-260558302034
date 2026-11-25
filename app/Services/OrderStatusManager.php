<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderStatusManager
{
    /**
     * Apply an allowed order status transition and record its history atomically.
     */
    public function transition(User $cashier, int $orderId, string $nextStatus, ?string $note = null): ?string
    {
        abort_unless($cashier->role === 'kasir', 403);

        return DB::transaction(function () use ($cashier, $orderId, $nextStatus, $note): ?string {
            $order = Order::query()->whereKey($orderId)->lockForUpdate()->firstOrFail();

            abort_unless($order->created_by === $cashier->id, 404);

            $currentStatus = $order->status;

            if ($nextStatus === $currentStatus) {
                return 'Pesanan sudah berada pada status tersebut.';
            }

            if (in_array($currentStatus, ['selesai', 'dibatalkan'], true)) {
                return 'Status pesanan sudah final dan tidak dapat diubah.';
            }

            $expectedNextStatus = match ($currentStatus) {
                'diterima' => 'diproses',
                'diproses' => 'siap_diambil',
                'siap_diambil' => 'selesai',
                default => null,
            };
            $isCancellation = $nextStatus === 'dibatalkan';

            if (! $isCancellation && $nextStatus !== $expectedNextStatus) {
                return 'Status hanya dapat bergerak ke tahap berikutnya.';
            }

            if ($isCancellation && $order->payments()->withTrashed()->exists()) {
                return 'Pesanan dengan catatan pembayaran tidak dapat dibatalkan.';
            }

            $order->update([
                'status' => $nextStatus,
                ...($nextStatus === 'selesai' ? ['completed_at' => now()] : []),
            ]);

            $order->statusHistories()->create([
                'changed_by' => $cashier->id,
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'note' => $note,
                'created_at' => now(),
            ]);

            return null;
        });
    }
}
