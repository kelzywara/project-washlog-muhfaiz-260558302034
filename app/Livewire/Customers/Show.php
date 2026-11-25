<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Detail Pelanggan',
    'pageDescription' => 'Informasi profil dan riwayat order pelanggan.',
])]
#[Title('Detail Pelanggan | Washlog')]
class Show extends CustomerComponent
{
    #[Locked]
    public int $customerId;

    public function mount(Customer $customer): void
    {
        $this->customerId = (int) $customer->getKey();
    }

    public function render(): View
    {
        $customer = Customer::query()->with('user')->findOrFail($this->customerId);
        $customer->setRelation('orders', $customer->orders()
            ->withTrashed()
            ->with(['items', 'payments' => fn (HasMany $query) => $query->withTrashed()->select(['id', 'order_id'])])
            ->latest('received_at')
            ->limit(10)
            ->get());

        return view('livewire.customers.show', [
            'customer' => $customer,
            'indexRoute' => route(auth()->user()->role.'.pelanggan.index'),
            'editRoute' => route(auth()->user()->role.'.pelanggan.edit', $customer),
        ]);
    }
}
