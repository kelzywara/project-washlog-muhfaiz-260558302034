<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Services\CustomerManagement;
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

    public string $historyEmail = '';

    public string $historyOrderNumber = '';

    public string $ownerPassword = '';

    public bool $identityVerified = false;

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

    public function linkHistory(CustomerManagement $customers): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        try {
            $validated = $this->validate([
                'historyEmail' => ['required', 'email', 'max:255'],
                'historyOrderNumber' => ['required', 'string', 'max:32'],
                'ownerPassword' => ['required', 'current_password'],
                'identityVerified' => ['accepted'],
            ], [
                'ownerPassword.current_password' => 'Kata sandi owner tidak sesuai.',
                'identityVerified.accepted' => 'Konfirmasi bahwa identitas pemilik nota telah diperiksa.',
            ]);

            $customers->linkHistory($this->customerId, auth()->id(), $validated['historyEmail'], $validated['historyOrderNumber']);
        } finally {
            $this->ownerPassword = '';
        }

        $this->reset('historyEmail', 'historyOrderNumber', 'identityVerified');
        $this->dispatch('washlog-alert', type: 'success', message: 'Riwayat pesanan berhasil ditautkan.');
    }
}
