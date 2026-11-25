<?php

namespace App\Livewire\Customers\Tracking;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Pesanan saya',
    'pageDescription' => 'Lihat status dan perkembangan cucian yang terhubung dengan akunmu.',
])]
#[Title('Pesanan Saya | Washlog')]
class Index extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);
    }

    public function render(): View
    {
        $orders = Order::query()
            ->whereHas('customer', fn ($query) => $query->where('user_id', auth()->id()))
            ->with('items')
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.customers.tracking.index', compact('orders'));
    }
}
