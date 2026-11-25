<?php

namespace App\Livewire\Owner\Services;

use Livewire\Component;

abstract class OwnerServiceComponent extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
    }
}
