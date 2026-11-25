<?php

namespace App\Livewire\Owner\Forecasts;

use App\Services\OrderForecastManager;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Prediksi Order Berbasis AI',
    'pageDescription' => 'Perkiraan jumlah pesanan laundry untuk tujuh hari mendatang berdasarkan histori Washlog.',
])]
#[Title('Prediksi Order | Washlog')]
class Index extends Component
{
    #[Url]
    public string $mode = 'operational';

    public function boot(): void
    {
        abort_unless(auth()->user()?->role === 'owner', 403);
    }

    public function render(OrderForecastManager $forecasts): View
    {
        $mode = in_array($this->mode, ['operational', 'demo'], true) ? $this->mode : 'operational';

        return view('livewire.owner.forecasts.index', [
            'forecast' => $forecasts->forecast($mode),
        ]);
    }

    public function selectMode(string $mode): void
    {
        abort_unless(in_array($mode, ['operational', 'demo'], true), 404);

        $this->mode = $mode;
    }
}
