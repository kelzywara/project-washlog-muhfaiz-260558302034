<?php

namespace App\Livewire\Customers;

use Livewire\Component;

abstract class CustomerComponent extends Component
{
    public function boot(): void
    {
        $this->authorizeCustomerManagement();
    }

    protected function authorizeCustomerManagement(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['owner', 'kasir'], true), 403);
    }
}
