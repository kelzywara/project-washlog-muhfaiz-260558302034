<?php

namespace App\Livewire\Owner\Services;

use App\Livewire\Owner\Services\Forms\ServiceForm;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Edit Layanan',
    'pageDescription' => 'Perbarui informasi dan harga layanan. Snapshot pesanan lama tetap tersimpan.',
])]
#[Title('Edit Layanan | Washlog')]
class Edit extends OwnerServiceComponent
{
    public ServiceForm $form;

    public function mount(Service $service): void
    {
        $this->form->setService($service);
    }

    public function save(): void
    {
        $service = Service::query()->findOrFail($this->form->service?->getKey());
        $service->update($this->form->validatedAttributes());

        session()->flash('success', 'Perubahan layanan berhasil disimpan.');

        $this->redirectRoute('owner.layanan.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.owner.services.edit');
    }
}
