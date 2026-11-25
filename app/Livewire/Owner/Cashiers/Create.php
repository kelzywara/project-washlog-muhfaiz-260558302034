<?php

namespace App\Livewire\Owner\Cashiers;

use App\Livewire\Owner\Cashiers\Forms\CashierForm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Tambah Kasir',
    'pageDescription' => 'Buat akun kasir baru dengan kredensial yang aman.',
])]
#[Title('Tambah Kasir | Washlog')]
class Create extends OwnerCashierComponent
{
    public CashierForm $form;

    public function save(): void
    {
        $this->cashierManagement->create($this->form->validatedForCreate());
        $this->form->reset();

        session()->flash('success', 'Akun kasir berhasil ditambahkan.');

        $this->redirectRoute('owner.kasir.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.owner.cashiers.create');
    }
}
