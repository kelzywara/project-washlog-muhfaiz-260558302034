<?php

namespace App\Livewire\Cashier;

use App\Models\Order;
use App\Services\OrderPaymentManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Antrean laundry',
    'pageDescription' => 'Pantau pesanan aktif yang dibuat oleh akun kasirmu dan perbarui tahap pengerjaannya.',
])]
#[Title('Antrean Kasir | Washlog')]
class OrderQueue extends Component
{
    use WithPagination;

    private const ACTIVE_STATUSES = ['diterima', 'diproses', 'siap_diambil'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'kasir', 403);
    }

    public function render(OrderPaymentManager $payments): View
    {
        $cashierId = auth()->id();
        $orders = Order::query()
            ->where('created_by', $cashierId)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->with(['customer', 'items'])
            ->orderByDesc('received_at')
            ->paginate(12);
        $paymentStatuses = $payments->queuePaymentStatuses($orders->getCollection());

        $statusCounts = collect(self::ACTIVE_STATUSES)->mapWithKeys(fn (string $status): array => [
            $status => Order::query()->where('created_by', $cashierId)->where('status', $status)->count(),
        ]);

        return view('livewire.cashier.order-queue', compact('orders', 'paymentStatuses', 'statusCounts'));
    }
}
