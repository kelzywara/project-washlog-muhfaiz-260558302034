<?php

namespace App\Livewire\Owner;

use App\Services\OrderPricing;
use App\Services\OwnerDashboardManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Ringkasan operasional',
    'pageDescription' => 'Pantau order, pelanggan, layanan, dan kas terbaru dari data operasional Washlog.',
])]
#[Title('Dashboard Owner | Washlog')]
class Dashboard extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
    }

    public function render(OwnerDashboardManager $dashboard, OrderPricing $pricing): View
    {
        return view('livewire.owner.dashboard', [
            'dashboard' => $dashboard->summarize(),
            'pricing' => $pricing,
        ]);
    }
}
