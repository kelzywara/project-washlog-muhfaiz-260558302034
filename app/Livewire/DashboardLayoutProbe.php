<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard')]
#[Title('Uji Layout Livewire')]
class DashboardLayoutProbe extends Component
{
    public function render(): View
    {
        return view('livewire.dashboard-layout-probe');
    }
}
