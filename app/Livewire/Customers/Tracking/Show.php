<?php

namespace App\Livewire\Customers\Tracking;

use App\Models\Order;
use App\Services\OrderDateFormatter;
use App\Services\OrderPaymentManager;
use App\Services\OrderPricing;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Tracking pesanan',
    'pageDescription' => 'Periksa tahap pengerjaan dan riwayat perubahan status pesananmu.',
])]
#[Title('Tracking Pesanan | Washlog')]
class Show extends Component
{
    #[Locked]
    public int $orderId;

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);
    }

    public function mount(Order $order): void
    {
        $this->customerOrder((int) $order->getKey());
        $this->orderId = (int) $order->getKey();
    }

    public function render(OrderDateFormatter $dates): View
    {
        $order = $this->customerOrder($this->orderId, [
            'items',
            'statusHistories' => fn ($query) => $query->with('changedBy')->orderBy('created_at'),
        ]);

        return view('livewire.customers.tracking.show', [
            'order' => $order,
            'dates' => $dates,
            'pricing' => app(OrderPricing::class),
            'paymentStatus' => app(OrderPaymentManager::class)->summary($order)['paymentStatus'],
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $relations
     */
    private function customerOrder(int $orderId, array $relations = []): Order
    {
        return Order::query()
            ->whereKey($orderId)
            ->whereHas('customer', fn ($query) => $query->visibleTo(auth()->id()))
            ->with($relations)
            ->firstOrFail();
    }
}
