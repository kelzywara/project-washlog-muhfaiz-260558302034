<?php

namespace App\Livewire\Owner\Cashiers;

use App\Services\CashierManagement;
use Livewire\Component;

abstract class OwnerCashierComponent extends Component
{
    protected CashierManagement $cashierManagement;

    public function boot(CashierManagement $cashierManagement): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);

        $this->cashierManagement = $cashierManagement;
    }
}
