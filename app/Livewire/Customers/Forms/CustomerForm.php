<?php

namespace App\Livewire\Customers\Forms;

use App\Models\Customer;
use Livewire\Attributes\Locked;
use Livewire\Form;

class CustomerForm extends Form
{
    #[Locked]
    public ?Customer $customer = null;

    public string $name = '';

    public ?string $phone = '';

    public ?string $address = '';

    public ?string $notes = '';

    /**
     * @return array<string, array<mixed>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function setCustomer(Customer $customer): void
    {
        $customer->loadMissing('user');
        $this->customer = $customer;
        $this->name = $customer->user?->name ?? $customer->name;
        $this->phone = $customer->user?->phone ?? $customer->phone ?? '';
        $this->address = $customer->address ?? '';
        $this->notes = $customer->notes ?? '';
    }

    /**
     * @return array{name: string, phone: ?string, address: ?string, notes: ?string}
     */
    public function validatedAttributes(): array
    {
        $validated = $this->validate();

        return [
            'name' => $validated['name'],
            'phone' => $validated['phone'] === '' ? null : $validated['phone'],
            'address' => $validated['address'] === '' ? null : $validated['address'],
            'notes' => $validated['notes'] === '' ? null : $validated['notes'],
        ];
    }
}
