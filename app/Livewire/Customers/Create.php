<?php

namespace App\Livewire\Customers;

use App\Livewire\Customers\Forms\CustomerForm;
use App\Services\CustomerManagement;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Tambah Pelanggan',
    'pageDescription' => 'Catat profil pelanggan laundry.',
])]
#[Title('Tambah Pelanggan | Washlog')]
class Create extends CustomerComponent
{
    public CustomerForm $form;

    public function save(CustomerManagement $customers): void
    {
        $this->authorizeCustomerManagement();
        $customers->create($this->form->validatedAttributes());
        $this->form->reset();

        session()->flash('success', 'Data pelanggan berhasil ditambahkan.');

        $this->redirectRoute(auth()->user()->role.'.pelanggan.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.customers.create', ['customer' => null]);
    }
}
