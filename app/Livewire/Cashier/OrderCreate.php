<?php

namespace App\Livewire\Cashier;

use App\Services\OrderPricing;
use App\Services\OrderWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Input Order Laundry',
    'pageDescription' => 'Pilih pelanggan dan layanan. Harga akhir selalu dihitung dari tarif yang tersimpan.',
])]
#[Title('Order Baru | Washlog')]
class OrderCreate extends OrderFormPage
{
    #[Locked]
    public string $submissionKey;

    #[Locked]
    public int $submittingCashierId;

    public function mount(): void
    {
        $this->submissionKey = (string) Str::uuid();
        $this->submittingCashierId = $this->cashier()->id;
    }

    public function addItem(): void
    {
        $this->cashier();
        $nextIndex = max(array_keys($this->form->items) ?: [-1]) + 1;
        $this->form->items[$nextIndex] = ['service_id' => '', 'quantity' => '1'];
    }

    public function removeItem(int $index): void
    {
        $this->cashier();

        if (! array_key_exists($index, $this->form->items)) {
            return;
        }

        if (count($this->form->items) === 1) {
            $this->form->items[$index] = ['service_id' => '', 'quantity' => '1'];
        } else {
            unset($this->form->items[$index]);
        }

        $this->resetValidation();
    }

    public function save(OrderWorkflow $orders): void
    {
        $cashier = $this->cashier();
        abort_unless($cashier->id === $this->submittingCashierId, 403);
        $attributes = $this->form->validatedAttributes();

        try {
            $order = $orders->create($cashier, $attributes, $this->submissionKey);
        } catch (ValidationException $exception) {
            $this->addWorkflowErrors($exception);

            return;
        }

        session()->flash('success', 'Order berhasil dibuat.');
        $this->redirectRoute('kasir.order.show', ['order' => $order], navigate: true);
    }

    public function render(OrderPricing $pricing): View
    {
        return view('livewire.cashier.order-create', $this->formViewData($pricing));
    }

    private function addWorkflowErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            $this->form->addError($field, $messages[0]);
        }
    }
}
