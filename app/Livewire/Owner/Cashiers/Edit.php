<?php

namespace App\Livewire\Owner\Cashiers;

use App\Livewire\Owner\Cashiers\Forms\CashierForm;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Edit Kasir',
    'pageDescription' => 'Perbarui nama, nomor HP, atau email akun kasir.',
])]
#[Title('Edit Kasir | Washlog')]
class Edit extends OwnerCashierComponent
{
    public CashierForm $form;

    public function mount(User $cashier): void
    {
        $cashier = $this->cashierManagement->findActiveCashier((int) $cashier->getKey());
        $this->form->setCashier($cashier);
    }

    public function save(): void
    {
        $cashierId = $this->form->cashierId;
        abort_if($cashierId === null, 404);

        $this->cashierManagement->update($cashierId, $this->form->validatedForUpdate());
        $this->form->reset();

        session()->flash('success', 'Data kasir berhasil diperbarui.');

        $this->redirectRoute('owner.kasir.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.owner.cashiers.edit');
    }
}
