<?php

namespace App\Livewire\Owner\Cashiers;

use App\Livewire\Owner\Cashiers\Forms\CashierPasswordForm;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Atur Ulang Password Kasir',
    'pageDescription' => 'Konfirmasi password owner sebelum mengatur ulang password kasir.',
])]
#[Title('Atur Ulang Password | Washlog')]
class ResetPassword extends OwnerCashierComponent
{
    public CashierPasswordForm $form;

    public function mount(User $cashier): void
    {
        $cashier = $this->cashierManagement->findActiveCashier((int) $cashier->getKey());
        $this->form->setCashierId((int) $cashier->getKey());
    }

    public function save(): void
    {
        $cashierId = $this->form->cashierId;
        abort_if($cashierId < 1, 404);

        $password = $this->form->validatedPassword();
        $this->cashierManagement->resetPassword($cashierId, $password);
        $this->form->reset();

        session()->flash('success', 'Password kasir berhasil diatur ulang.');

        $this->redirectRoute('owner.kasir.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.owner.cashiers.reset-password');
    }
}
