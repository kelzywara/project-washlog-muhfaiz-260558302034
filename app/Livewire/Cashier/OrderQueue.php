<?php

namespace App\Livewire\Cashier;

use App\Models\Order;
use App\Services\OrderPaymentManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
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

    #[Url(as: 'status', except: 'aktif')]
    public string $statusFilter = 'aktif';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'kasir', 403);
    }

    public function render(OrderPaymentManager $payments): View
    {
        $cashierId = auth()->id();
        $filters = ['aktif' => 'Pesanan aktif', 'semua' => 'Semua transaksi', 'siap_diambil' => 'Siap diambil', 'selesai' => 'Selesai dan diambil', 'dibatalkan' => 'Dibatalkan'];
        $status = array_key_exists($this->statusFilter, $filters) ? $this->statusFilter : 'aktif';
        $search = mb_substr(trim($this->search), 0, 80);
        $orders = Order::query()
            ->where('created_by', $cashierId)
            ->when($status === 'aktif', fn ($query) => $query->whereIn('status', self::ACTIVE_STATUSES))
            ->when(! in_array($status, ['aktif', 'semua'], true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->whereLike('order_number', '%'.$search.'%')
                ->orWhereHas('customer', fn ($customer) => $customer->whereLike('name', '%'.$search.'%'))))
            ->with(['customer:id,name', 'items'])
            ->latest('received_at')->latest('id')
            ->paginate(12);
        $paymentStatuses = $payments->queuePaymentStatuses($orders->getCollection());

        $counts = Order::query()->where('created_by', $cashierId)->whereIn('status', self::ACTIVE_STATUSES)
            ->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $statusCounts = $counts->all() + array_fill_keys(self::ACTIVE_STATUSES, 0);

        return view('livewire.cashier.order-queue', compact('orders', 'paymentStatuses', 'statusCounts', 'filters', 'status'));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }
}
