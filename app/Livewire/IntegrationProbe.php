<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class IntegrationProbe extends Component
{
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }

    public function notifySuccess(): void
    {
        $this->dispatch('washlog-alert', type: 'success', message: 'Aksi probe berhasil.');
    }

    public function render(): View
    {
        return view('livewire.integration-probe');
    }
}
