<?php

namespace App\Livewire\Customers;

use App\Livewire\Customers\Forms\CustomerForm;
use App\Models\Customer;
use App\Services\CustomerManagement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Edit Pelanggan',
    'pageDescription' => 'Perbarui data profil pelanggan.',
])]
#[Title('Edit Pelanggan | Washlog')]
class Edit extends CustomerComponent
{
    public CustomerForm $form;

    public function mount(Customer $customer): void
    {
        $this->form->setCustomer($customer);
    }

    public function save(CustomerManagement $customers): void
    {
        $this->authorizeCustomerManagement();
        $customerId = $this->form->customer?->getKey();
        abort_if($customerId === null, 404);

        $customers->update((int) $customerId, $this->form->validatedAttributes());

        session()->flash('success', 'Data pelanggan berhasil diperbarui.');

        $this->redirectRoute(auth()->user()->role.'.pelanggan.index', navigate: true);
    }

    public function render(): View
    {
        $customer = Customer::query()->with('user')->findOrFail($this->form->customer?->getKey());

        return view('livewire.customers.edit', compact('customer'));
    }
}
