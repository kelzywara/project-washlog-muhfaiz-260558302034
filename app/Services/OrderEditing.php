<?php

namespace App\Services;

use App\Models\Order;

class OrderEditing
{
    public function restrictionFor(Order $order): ?string
    {
        if ($order->status !== 'diterima') {
            return 'Order hanya dapat diedit saat statusnya masih diterima.';
        }

        if ($order->payments()->withTrashed()->exists()) {
            return 'Order tidak dapat diedit karena sudah memiliki catatan pembayaran.';
        }

        return null;
    }
}
