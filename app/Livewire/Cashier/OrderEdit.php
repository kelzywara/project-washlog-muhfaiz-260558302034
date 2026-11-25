<?php

namespace App\Livewire\Cashier;

use App\Models\Order;
use App\Services\OrderEditing;
use App\Services\OrderPricing;
use App\Services\OrderWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Throwable;

#[Layout('layouts::dashboard', [
    'pageTitle' => 'Edit Pesanan',
    'pageDescription' => 'Perbaiki pelanggan, layanan, kuantitas, atau catatan order.',
])]
#[Title('Edit Order | Washlog')]
class OrderEdit extends OrderFormPage
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public bool $hasSubmitted = false;

    public function mount(Order $order, OrderEditing $editing): void
    {
        $this->cashier();
        $order = $this->ownedOrder((int) $order->getKey());
        $restriction = $editing->restrictionFor($order);

        if ($restriction !== null) {
            session()->flash('error', $restriction);
            $this->redirectRoute('kasir.order.show', ['order' => $order], navigate: true);

            return;
        }

        $this->orderId = (int) $order->getKey();
        $this->form->setOrder($order);
    }

    public function addItem(OrderEditing $editing): void
    {
        if (! $this->ensureOrderIsEditable($editing)) {
            return;
        }

        $nextIndex = max(array_keys($this->form->items) ?: [-1]) + 1;
        $this->form->items[$nextIndex] = ['service_id' => '', 'quantity' => '1'];
    }

    public function removeItem(int $index, OrderEditing $editing): void
    {
        if (! $this->ensureOrderIsEditable($editing)) {
            return;
        }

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

    public function save(OrderEditing $editing, OrderWorkflow $orders): void
    {
        $cashier = $this->cashier();
        $order = $this->ownedOrder($this->orderId);
        $restriction = $editing->restrictionFor($order);

        if ($restriction !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $restriction);

            return;
        }

        $attributes = $this->form->validatedAttributes();

        if ($this->hasSubmitted) {
            return;
        }

        $this->hasSubmitted = true;

        try {
            $restriction = $orders->update($cashier, $this->orderId, $attributes);
        } catch (ValidationException $exception) {
            $this->hasSubmitted = false;
            $this->addWorkflowErrors($exception);

            return;
        } catch (Throwable $exception) {
            $this->hasSubmitted = false;

            throw $exception;
        }

        if ($restriction !== null) {
            $this->hasSubmitted = false;
            $this->dispatch('washlog-alert', type: 'error', message: $restriction);

            return;
        }

        session()->flash('success', 'Perubahan order berhasil disimpan.');
        $this->redirectRoute('kasir.order.show', ['order' => $this->orderId], navigate: true);
    }

    public function render(OrderPricing $pricing, OrderEditing $editing): View
    {
        $order = $this->ownedOrder($this->orderId);
        $restriction = $editing->restrictionFor($order);

        return view('livewire.cashier.order-edit', [
            ...$this->formViewData($pricing, $order),
            'editRestriction' => $restriction,
        ]);
    }

    private function ensureOrderIsEditable(OrderEditing $editing): bool
    {
        $this->cashier();
        $order = $this->ownedOrder($this->orderId);
        $restriction = $editing->restrictionFor($order);

        if ($restriction !== null) {
            $this->dispatch('washlog-alert', type: 'error', message: $restriction);

            return false;
        }

        return true;
    }

    private function addWorkflowErrors(ValidationException $exception): void
    {
        foreach ($exception->errors() as $field => $messages) {
            $this->form->addError($field, $messages[0]);
        }
    }
}
