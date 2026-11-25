<?php

namespace App\Livewire\Owner\Services;

use App\Livewire\Owner\Services\Forms\ServiceForm;
use App\Models\Service;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Tambah Layanan',
    'pageDescription' => 'Tambahkan pilihan layanan beserta harga dan estimasi pengerjaannya.',
])]
#[Title('Tambah Layanan | Washlog')]
class Create extends OwnerServiceComponent
{
    public ServiceForm $form;

    public function save(): void
    {
        Service::query()->create($this->form->validatedAttributes());

        session()->flash('success', 'Layanan baru berhasil ditambahkan.');

        $this->redirectRoute('owner.layanan.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.owner.services.create');
    }
}
