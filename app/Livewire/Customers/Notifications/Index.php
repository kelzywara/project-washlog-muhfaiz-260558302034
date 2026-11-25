<?php

namespace App\Livewire\Customers\Notifications;

use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\OrderDateFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Notifikasi',
    'pageDescription' => 'Pembaruan status dari pesanan yang terhubung dengan akunmu.',
])]
#[Title('Notifikasi | Washlog')]
class Index extends Component
{
    use WithPagination;

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'pelanggan', 403);
    }

    public function render(OrderDateFormatter $dates): View
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        $notifications = OrderStatusHistory::query()
            ->whereNotNull('from_status')
            ->whereHas('order.customer', fn (Builder $query) => $query->where('user_id', $user->getKey()))
            ->with(['order:id,order_number,customer_id'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('livewire.customers.notifications.index', [
            'notifications' => $notifications,
            'dates' => $dates,
        ]);
    }
}
