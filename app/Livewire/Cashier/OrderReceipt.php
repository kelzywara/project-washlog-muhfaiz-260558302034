<?php

namespace App\Livewire\Cashier;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderDateFormatter;
use App\Services\OrderPaymentManager;
use App\Services\OrderPricing;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.receipt')]
#[Title('Nota Order | Washlog')]
class OrderReceipt extends Component
{
    #[Locked]
    public int $orderId;

    public function boot(): void
    {
        $this->cashier();
    }

    public function mount(Order $order): void
    {
        $this->cashier();
        $this->authorizeOrder($order);
        $this->orderId = (int) $order->getKey();
    }

    public function render(
        OrderPaymentManager $payments,
        OrderDateFormatter $dates,
        OrderPricing $pricing,
    ): View {
        $order = Order::query()
            ->with(['customer', 'items'])
            ->findOrFail($this->orderId);
        $this->authorizeOrder($order);

        return view('livewire.cashier.order-receipt', [
            'order' => $order,
            'paymentSummary' => $payments->summary($order),
            'paymentManager' => $payments,
            'dates' => $dates,
            'pricing' => $pricing,
        ]);
    }

    private function cashier(): User
    {
        $cashier = auth()->user();
        abort_unless($cashier instanceof User && $cashier->role === 'kasir', 403);

        return $cashier;
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless($order->created_by === auth()->id(), 404);
    }
}
