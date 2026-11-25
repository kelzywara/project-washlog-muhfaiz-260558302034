<?php

use App\Livewire\IntegrationProbe;
use Livewire\Livewire;

it('renders the isolated integration page with its Livewire component and scripts', function () {
    $this->get(route('livewire.probe'))
        ->assertOk()
        ->assertSee('Uji Livewire Washlog')
        ->assertSeeLivewire('integration-probe')
        ->assertSee('livewire.js', false);
});

it('updates the counter when its action is called', function () {
    Livewire::test(IntegrationProbe::class)
        ->assertSee('Nilai: 0')
        ->call('increment')
        ->assertSee('Nilai: 1')
        ->assertSet('count', 1);
});

it('dispatches a browser alert event from the Livewire probe', function () {
    Livewire::test(IntegrationProbe::class)
        ->call('notifySuccess')
        ->assertDispatched('washlog-alert');
});
